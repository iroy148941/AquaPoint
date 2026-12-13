<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CustomerImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function upload(string $content, string $name = 'customers.csv', string $as = 'counter')
    {
        $file = UploadedFile::fake()->createWithContent($name, $content);

        return $this->actingAs(User::where('username', $as)->first())->post('/customers/import', ['file' => $file]);
    }

    public function test_the_clean_sample_file_imports_every_row(): void
    {
        $before = Customer::count();

        $this->upload(file_get_contents(base_path('docs/sample_customers.csv')))
            ->assertOk()->assertSee('15 imported')->assertSee('0 rejected');

        $this->assertSame($before + 15, Customer::count());
        $this->assertDatabaseHas('customers', ['customer_name' => 'Aling Nena Sari-sari Store', 'customer_type' => 'Sari-sari Store']);
    }

    public function test_messy_file_imports_good_rows_and_reports_every_bad_one(): void
    {
        $csv = <<<'CSV'
customer_name,contact_number,address,customer_type
Ana Reyes,09170000001,"Purok Durian, Tagum City",Household
,09170000002,"Purok Mabini, Tagum City",Household
Ben Cruz,12ab,"Purok Rizal, Tagum City",Household
Carla Diaz,09170000004,"Purok Narra, Tagum City",Spaceship
Ana Reyes Again,09170000001,"Purok Durian, Tagum City",Household
Dan Lim,09170000005,"Purok Camia, Tagum City"
Eva Tan,09170000006,"Purok Camia, Tagum City",Office
Maria Santos,09175550142,"Purok Durian, Tagum City",Household
CSV;
        $before = Customer::count();

        $this->upload($csv)->assertOk()
            ->assertSee('2 imported')->assertSee('6 rejected')
            ->assertSee('Customer name is blank')               // line 3
            ->assertSee('Contact number is not valid')          // line 4
            ->assertSee('Customer type must be one of')         // line 5
            ->assertSee('Duplicate: contact number already belongs to Ana Reyes')   // line 6, same file
            ->assertSee('Wrong number of columns')              // line 7
            ->assertSee('already belongs to Maria Santos');     // line 9, already in the database

        $this->assertSame($before + 2, Customer::count());
        $this->assertDatabaseHas('customers', ['customer_name' => 'Eva Tan']);
        $this->assertDatabaseMissing('customers', ['customer_name' => 'Ben Cruz']);
    }

    public function test_rejected_rows_show_their_line_numbers(): void
    {
        $csv = "customer_name,contact_number,address,customer_type\nGood One,09171110001,Purok 1,Household\n,09171110002,Purok 2,Household\n";

        $html = $this->upload($csv)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<td>3<\/td>/', $html); // header is line 1
    }

    public function test_uploading_twice_does_not_create_duplicates(): void
    {
        $csv = "customer_name,contact_number,address,customer_type\nZed Aquino,09171110009,Purok 9,Household\n";
        $this->upload($csv)->assertSee('1 imported');
        $this->upload($csv)->assertSee('0 imported')->assertSee('1 rejected');
        $this->assertSame(1, Customer::where('customer_name', 'Zed Aquino')->count());
    }

    public function test_missing_column_or_empty_file_is_refused_without_crashing(): void
    {
        $this->upload("customer_name,address\nAna,Purok 1\n")->assertOk()->assertSee('Missing column(s)')->assertSee('contact_number');
        $this->upload('')->assertOk()->assertSee('The file is empty');
        $this->assertDatabaseMissing('customers', ['customer_name' => 'Ana']);
    }

    public function test_excel_style_bom_header_is_accepted(): void
    {
        $csv = "\xEF\xBB\xBFcustomer_name,contact_number,address,customer_type\nBom Test,09171110010,Purok 3,Office\n";
        $this->upload($csv)->assertSee('1 imported');
    }

    public function test_wrong_file_type_and_missing_file_get_clear_errors(): void
    {
        $this->upload('x', 'photo.png')->assertSessionHasErrors('file');
        $this->actingAs(User::where('username', 'counter')->first())->post('/customers/import', [])->assertSessionHasErrors('file');
    }

    public function test_only_owner_and_staff_can_import(): void
    {
        $this->upload('x', 'customers.csv', 'rider')->assertForbidden();
        $this->upload('x', 'customers.csv', 'customer')->assertForbidden();
    }
}
