<?php

namespace Tests\Feature;

use App\Models\JobCard;
use App\Models\JobCardPerson;
use App\Models\User;
use App\Http\Resources\JobCardResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JobCardApiTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'jobCardPersonId' => JobCardPerson::query()->where('status', 'active')->value('id'),
            'companyName' => 'Northline Denim Co.',
            'cardDate' => '2026-12-28',
            'paper' => 'Kraft Card',
            'gsm' => '350',
            'cardSize' => '2 x 4 in',
            'tagQuantity' => 1200,
            'sheetQuantity' => 150,
            'cuttingSize' => '8 x 12 in',
            'lamination' => 'Matt',
            'machineMan' => 'Usman Ali',
            'press' => 'GTO-52',
            'color' => 'Black / Cream',
            'varnish' => false,
            'screenPrinting' => false,
            'uv' => false,
            'pasting' => false,
            'die' => true,
            'dieCutting' => true,
            'eyelet' => false,
            'cord' => false,
            'foil' => true,
            'emboss' => false,
            'status' => 'Pending',
            'dcNumber' => '',
            'dcQuantity' => 0,
            'invoiceNumber' => '',
            'invoiceQuantity' => 0,
            'remarks' => 'Keep the foil registration aligned with the sample.',
        ], $overrides);
    }

    private function createCard(array $overrides = []): JobCard
    {
        $response = $this->postJson('/api/job-cards', $this->payload($overrides))->assertCreated();

        return JobCard::query()->where('job_card_number', $response->json('data.id'))->firstOrFail();
    }

    public function test_guests_cannot_access_any_job_card_endpoint(): void
    {
        $card = $this->actingAs(User::factory()->create())->postJson('/api/job-cards', $this->payload())->assertCreated()->json('data.id');
        Auth::forgetGuards();

        $this->getJson('/api/job-cards')->assertUnauthorized();
        $this->getJson('/api/job-cards/'.$card)->assertUnauthorized();
        $this->postJson('/api/job-cards', $this->payload())->assertUnauthorized();
        $this->putJson('/api/job-cards/'.$card, ['status' => 'Completed'])->assertUnauthorized();
        $this->deleteJson('/api/job-cards/'.$card)->assertUnauthorized();
    }

    public function test_authenticated_user_can_list_job_cards_with_pagination_metadata(): void
    {
        $this->actingAs(User::factory()->create());
        $this->createCard();
        $this->createCard(['companyName' => 'Morrow Studio']);

        $this->getJson('/api/job-cards?per_page=1&page=2')
            ->assertOk()->assertJsonPath('success', true)->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.current_page', 2)->assertJsonCount(1, 'data');
    }

    public function test_listing_defaults_to_fifteen_records_per_page(): void
    {
        $this->actingAs(User::factory()->create());
        for ($index = 0; $index < 16; $index++) $this->createCard(['companyName' => 'Company '.$index]);

        $this->getJson('/api/job-cards')->assertOk()
            ->assertJsonPath('meta.per_page', 15)->assertJsonPath('meta.total', 16)->assertJsonCount(15, 'data');
    }

    public function test_listing_returns_only_table_columns_and_a_smaller_payload_than_the_previous_full_listing_shape(): void
    {
        $this->actingAs(User::factory()->create());
        $card = $this->createCard();

        $listing = $this->getJson('/api/job-cards')->assertOk();
        $listingKeys = array_keys($listing->json('data.0'));
        $this->assertSame(['id', 'jobCardPersonId', 'jobCardPerson', 'companyName', 'cardDate', 'tagQuantity', 'status', 'dcNumber', 'invoiceNumber'], $listingKeys);

        $previousListingShape = [
            'success' => true,
            'message' => 'Job cards retrieved successfully.',
            'data' => [(new JobCardResource($card))->resolve()],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1, 'last_page' => 1],
        ];
        $previousBytes = strlen(json_encode($previousListingShape, JSON_THROW_ON_ERROR));
        $optimizedBytes = strlen($listing->getContent());

        $this->assertLessThan($previousBytes, $optimizedBytes);
        if (getenv('JOB_CARD_BENCHMARK') === '1') {
            fwrite(STDOUT, sprintf("Job Cards list payload: %d B before, %d B after (%.1f%% smaller).\n", $previousBytes, $optimizedBytes, (1 - $optimizedBytes / $previousBytes) * 100));
        }
    }

    public function test_listing_query_count_stays_constant_without_per_record_queries(): void
    {
        $this->actingAs(User::factory()->create());
        for ($index = 0; $index < 3; $index++) $this->createCard(['companyName' => 'Company '.$index]);
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->getJson('/api/job-cards')->assertOk();

        $jobCardQueries = array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains(strtolower($query['query']), 'job_cards'));
        $this->assertLessThanOrEqual(3, count($jobCardQueries), 'Pagination and its eager person-name data should not issue per-record lookups.');
    }

    public function test_authenticated_user_can_create_job_card_with_server_generated_unique_number(): void
    {
        $this->actingAs(User::factory()->create());

        $created = $this->postJson('/api/job-cards', $this->payload())
            ->assertCreated()->assertJsonPath('data.id', 'VA-JC-1')
            ->assertJsonPath('data.status', 'Pending')->assertJsonPath('data.sheetQuantity', 150);
        $this->postJson('/api/job-cards', $this->payload(['companyName' => 'Morrow Studio']))
            ->assertCreated()->assertJsonPath('data.id', 'VA-JC-2');

        $this->assertNotSame($created->json('data.id'), JobCard::query()->latest('id')->firstOrFail()->job_card_number);
        $this->assertDatabaseCount('job_cards', 2);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/job-cards', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['cardDate', 'paper', 'cardSize', 'sheetQuantity']);
    }

    public function test_job_card_numbers_cannot_be_supplied_or_changed_by_a_client(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/job-cards', $this->payload(['jobCardNumber' => 'VA-JC-0000001']))
            ->assertUnprocessable()->assertJsonValidationErrors('jobCardNumber');
        $card = $this->createCard();
        $this->putJson('/api/job-cards/'.$card->job_card_number, ['jobCardNumber' => $card->job_card_number])
            ->assertUnprocessable()->assertJsonValidationErrors('jobCardNumber');
    }

    public function test_authenticated_user_can_retrieve_an_individual_job_card(): void
    {
        $this->actingAs(User::factory()->create());
        $card = $this->createCard();

        $this->getJson('/api/job-cards/'.$card->job_card_number)->assertOk()
            ->assertJsonPath('data.id', $card->job_card_number)
            ->assertJsonPath('data.companyName', 'Northline Denim Co.')
            ->assertJsonPath('data.paper', 'Kraft Card')
            ->assertJsonPath('data.dieCutting', true)
            ->assertJsonPath('data.machineMan', 'Usman Ali')
            ->assertJsonPath('data.press', 'GTO-52')
            ->assertJsonPath('data.foil', true)
            ->assertJsonPath('data.emboss', false)
            ->assertJsonPath('data.remarks', 'Keep the foil registration aligned with the sample.');
    }

    public function test_job_card_can_be_partially_updated_without_changing_other_fields(): void
    {
        $this->actingAs(User::factory()->create());
        $card = $this->createCard();

        $this->patchJson('/api/job-cards/'.$card->job_card_number, [
            'status' => 'In Progress',
            'dcNumber' => 'DC-26-04',
            'machineMan' => 'Hassan Shah',
            'press' => 'GTO-52',
            'foil' => true,
            'emboss' => true,
            'remarks' => 'Deliver the approved sample with this batch.',
        ])
            ->assertOk()->assertJsonPath('data.status', 'In Progress')->assertJsonPath('data.dcNumber', 'DC-26-04')
            ->assertJsonPath('data.paper', 'Kraft Card')->assertJsonPath('data.machineMan', 'Hassan Shah')
            ->assertJsonPath('data.press', 'GTO-52')->assertJsonPath('data.foil', true)->assertJsonPath('data.emboss', true)
            ->assertJsonPath('data.remarks', 'Deliver the approved sample with this batch.');
    }

    public function test_job_card_is_soft_deleted_and_disappears_from_normal_reads(): void
    {
        $this->actingAs(User::factory()->create());
        $card = $this->createCard();

        $this->deleteJson('/api/job-cards/'.$card->job_card_number)->assertOk()->assertJsonPath('success', true);
        $this->assertSoftDeleted('job_cards', ['id' => $card->id]);
        $this->getJson('/api/job-cards/'.$card->job_card_number)->assertNotFound();
        $this->getJson('/api/job-cards')->assertJsonCount(0, 'data');
    }

    public function test_search_matches_job_number_company_and_person(): void
    {
        $this->actingAs(User::factory()->create());
        $sara = JobCardPerson::query()->create(['name' => 'Sara Khan', 'status' => 'active']);
        $bilal = JobCardPerson::query()->create(['name' => 'Bilal', 'status' => 'active']);
        $target = $this->createCard(['jobCardPersonId' => $sara->id, 'companyName' => 'Morrow Studio']);
        $this->createCard(['jobCardPersonId' => $bilal->id, 'companyName' => 'Other Co.']);

        $this->getJson('/api/job-cards?search='.urlencode($target->job_card_number))->assertJsonCount(1, 'data');
        $this->getJson('/api/job-cards?search=Morrow')->assertJsonCount(1, 'data')->assertJsonPath('data.0.companyName', 'Morrow Studio');
        $this->getJson('/api/job-cards?search=Sara')->assertJsonCount(1, 'data')->assertJsonPath('data.0.jobCardPerson', 'Sara Khan');
    }

    public function test_status_and_product_type_filters_work(): void
    {
        $this->actingAs(User::factory()->create());
        $kraftCard = $this->createCard(['status' => 'Completed', 'paper' => 'Kraft Card']);
        $this->createCard(['status' => 'Pending', 'paper' => 'Art Paper']);

        $this->getJson('/api/job-cards?status=Completed')->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'Completed');
        $this->getJson('/api/job-cards?product_type=Kraft')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $kraftCard->job_card_number);
    }

    public function test_date_range_and_sort_filters_work(): void
    {
        $this->actingAs(User::factory()->create());
        $this->createCard(['cardDate' => '2026-12-20']);
        $this->createCard(['cardDate' => '2026-12-28']);

        $this->getJson('/api/job-cards?date_from=2026-12-25&date_to=2026-12-31&sort_by=cardDate&sort_direction=asc')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.cardDate', '2026-12-28');
    }

    public function test_invalid_status_is_rejected_for_create_filter_and_update(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/job-cards', $this->payload(['status' => 'Archived']))->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->getJson('/api/job-cards?status=Archived')->assertUnprocessable()->assertJsonValidationErrors('status');
        $card = $this->createCard();
        $this->patchJson('/api/job-cards/'.$card->job_card_number, ['status' => 'Archived'])->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_missing_job_card_returns_not_found_for_read_update_and_delete(): void
    {
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/job-cards/VA-JC-9999999')->assertNotFound();
        $this->putJson('/api/job-cards/VA-JC-9999999', ['status' => 'Completed'])->assertNotFound();
        $this->deleteJson('/api/job-cards/VA-JC-9999999')->assertNotFound();
    }
}
