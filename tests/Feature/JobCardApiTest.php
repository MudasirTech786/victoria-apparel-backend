<?php

namespace Tests\Feature;

use App\Http\Resources\JobCardResource;
use App\Models\JobCard;
use App\Models\JobCardPerson;
use App\Models\User;
use Carbon\CarbonImmutable;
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
            'issuerCompanyCode' => 'VA',
            'companyName' => 'Northline Denim Co.',
            'cardDate' => '2026-12-28',
            'paper' => 'Kraft Card',
            'gsm' => '350',
            'cardSize' => '2 x 4 in',
            'tagQuantity' => 1200,
            'labelQuantity' => 1100,
            'sheetQuantity' => '150',
            'cuttingSize' => '8 x 12 in',
            'cuttingSizeQuantity' => 150,
            'paperLabel' => 'Paper label stock',
            'satinLabel' => 'Satin label stock',
            'puPatch' => 'PU patch stock',
            'tissuePaper' => 'White tissue',
            'inLayCard' => 'Inlay card stock',
            'hangTag' => 'Hang tag stock',
            'thermelSticker' => 'Thermel sticker stock',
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
            'paperCutting' => true,
            'ultrasonicCutting' => true,
            'leatherStamping' => true,
            'eyelet' => false,
            'cord' => false,
            'foil' => true,
            'emboss' => false,
            'status' => 'Pending',
            'dcNumber' => '',
            'dcQuantity' => 0,
            'invoiceNumber' => '',
            'invoiceQuantity' => 0,
            'poNumber' => 'PO-VA-1200',
            'poQuantity' => 1200,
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
        $this->getJson('/api/job-cards/selection-ids')->assertUnauthorized();
        $this->postJson('/api/job-cards/bulk-details', ['ids' => ['VA-2026-12-000001']])->assertUnauthorized();
        $this->getJson('/api/job-card-suggestions?field=remarks&search=sample')->assertUnauthorized();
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
        for ($index = 0; $index < 16; $index++) {
            $this->createCard(['companyName' => 'Company '.$index]);
        }

        $this->getJson('/api/job-cards')->assertOk()
            ->assertJsonPath('meta.per_page', 15)->assertJsonPath('meta.total', 16)->assertJsonCount(15, 'data');
    }

    public function test_selection_ids_returns_all_matching_records_across_pages_and_respects_filters(): void
    {
        $this->actingAs(User::factory()->create());
        $ids = [];
        for ($index = 0; $index < 17; $index++) {
            $response = $this->postJson('/api/job-cards', $this->payload([
                'companyName' => $index < 16 ? 'Bulk Selection Client' : 'Other Client',
                'status' => $index < 15 ? 'In Progress' : 'Completed',
            ]))->assertCreated();
            $ids[] = $response->json('data.id');
        }

        $this->getJson('/api/job-cards?search=Bulk%20Selection&status=In%20Progress&per_page=5&page=1')
            ->assertOk()->assertJsonPath('meta.total', 15)->assertJsonCount(5, 'data');
        $this->getJson('/api/job-cards?search=Bulk%20Selection&status=In%20Progress&per_page=5&page=2')
            ->assertOk()->assertJsonPath('meta.total', 15)->assertJsonCount(5, 'data');

        $selection = $this->getJson('/api/job-cards/selection-ids?search=Bulk%20Selection&status=In%20Progress')
            ->assertOk()->assertJsonCount(15, 'data');
        $this->assertEqualsCanonicalizing(array_slice($ids, 0, 15), $selection->json('data'));
    }

    public function test_bulk_details_returns_complete_mixed_company_cards_in_requested_order(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->postJson('/api/job-cards', $this->payload(['issuerCompanyCode' => 'VA']))
            ->assertCreated()->json('data.id');
        $second = $this->postJson('/api/job-cards', $this->payload(['issuerCompanyCode' => 'RP', 'companyName' => 'Rohan Client', 'poNumber' => 'PO-RP-77', 'poQuantity' => 77]))
            ->assertCreated()->json('data.id');

        $this->postJson('/api/job-cards/bulk-details', ['ids' => [$second, $first]])
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second)
            ->assertJsonPath('data.0.issuerCompanyName', 'Rohan Printers')
            ->assertJsonPath('data.0.companyName', 'Rohan Client')
            ->assertJsonPath('data.0.poNumber', 'PO-RP-77')
            ->assertJsonPath('data.0.poQuantity', 77)
            ->assertJsonPath('data.1.id', $first)
            ->assertJsonPath('data.1.issuerCompanyName', 'Victoria Apparel')
            ->assertJsonPath('data.1.paper', 'Kraft Card')
            ->assertJsonPath('data.1.remarks', 'Keep the foil registration aligned with the sample.');
    }

    public function test_bulk_details_rejects_empty_duplicate_and_unavailable_ids(): void
    {
        $this->actingAs(User::factory()->create());
        $card = $this->createCard();

        $this->postJson('/api/job-cards/bulk-details', ['ids' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->postJson('/api/job-cards/bulk-details', ['ids' => [$card->job_card_number, $card->job_card_number]])
            ->assertUnprocessable()->assertJsonValidationErrors('ids.1');
        $this->postJson('/api/job-cards/bulk-details', ['ids' => [$card->job_card_number, 'VA-NOT-AVAILABLE']])
            ->assertNotFound()->assertJsonPath('success', false);
    }

    public function test_listing_returns_only_table_columns_and_a_smaller_payload_than_the_previous_full_listing_shape(): void
    {
        $this->actingAs(User::factory()->create());
        $card = $this->createCard();

        $listing = $this->getJson('/api/job-cards')->assertOk();
        $listingKeys = array_keys($listing->json('data.0'));
        $this->assertSame(['id', 'jobCardPersonId', 'jobCardPerson', 'companyName', 'issuerCompanyName', 'issuerCompanyCode', 'cardDate', 'tagQuantity', 'status', 'dcNumber', 'invoiceNumber', 'poNumber', 'poQuantity'], $listingKeys);
        $listing->assertJsonPath('data.0.poNumber', 'PO-VA-1200')->assertJsonPath('data.0.poQuantity', 1200);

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
        for ($index = 0; $index < 3; $index++) {
            $this->createCard(['companyName' => 'Company '.$index]);
        }
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->getJson('/api/job-cards')->assertOk();

        $jobCardQueries = array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains(strtolower($query['query']), 'job_cards'));
        $this->assertLessThanOrEqual(3, count($jobCardQueries), 'Pagination and its eager person-name data should not issue per-record lookups.');
    }

    public function test_authenticated_user_can_create_job_card_with_server_generated_unique_number(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 10:00:00', 'Asia/Karachi'));
        $this->actingAs(User::factory()->create());

        $created = $this->postJson('/api/job-cards', $this->payload())
            ->assertCreated()->assertJsonPath('data.id', 'VA-2026-12-000001')
            ->assertJsonPath('data.issuerCompanyName', 'Victoria Apparel')->assertJsonPath('data.issuerCompanyCode', 'VA')
            ->assertJsonPath('data.status', 'Pending')->assertJsonPath('data.sheetQuantity', '150');
        $this->assertSame('PO-VA-1200', $created->json('data.poNumber'));
        $this->assertSame(1200, $created->json('data.poQuantity'));
        $this->postJson('/api/job-cards', $this->payload(['companyName' => 'Morrow Studio']))
            ->assertCreated()->assertJsonPath('data.id', 'VA-2026-12-000002');

        $this->assertNotSame($created->json('data.id'), JobCard::query()->latest('id')->firstOrFail()->job_card_number);
        $this->assertDatabaseCount('job_cards', 2);
    }

    public function test_label_and_cutting_quantities_and_paper_cutting_are_saved_updated_and_returned(): void
    {
        $this->actingAs(User::factory()->create());
        $card = $this->createCard();

        $this->getJson('/api/job-cards/'.$card->job_card_number)
            ->assertOk()
            ->assertJsonPath('data.labelQuantity', 1100)
            ->assertJsonPath('data.cuttingSizeQuantity', 150)
            ->assertJsonPath('data.paperCutting', true)
            ->assertJsonPath('data.paperLabel', 'Paper label stock')
            ->assertJsonPath('data.satinLabel', 'Satin label stock')
            ->assertJsonPath('data.puPatch', 'PU patch stock')
            ->assertJsonPath('data.tissuePaper', 'White tissue')
            ->assertJsonPath('data.inLayCard', 'Inlay card stock')
            ->assertJsonPath('data.hangTag', 'Hang tag stock')
            ->assertJsonPath('data.thermelSticker', 'Thermel sticker stock')
            ->assertJsonPath('data.ultrasonicCutting', true)
            ->assertJsonPath('data.leatherStamping', true);

        $this->patchJson('/api/job-cards/'.$card->job_card_number, [
            'labelQuantity' => 900,
            'cuttingSizeQuantity' => 75,
            'paperCutting' => false,
        ])->assertOk()
            ->assertJsonPath('data.labelQuantity', 900)
            ->assertJsonPath('data.cuttingSizeQuantity', 75)
            ->assertJsonPath('data.paperCutting', false);
    }

    public function test_company_sequences_are_independent_and_reset_each_month(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 10:00:00', 'Asia/Karachi'));
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/job-cards', $this->payload(['issuerCompanyCode' => 'VA']))
            ->assertCreated()->assertJsonPath('data.id', 'VA-2026-12-000001');
        $this->postJson('/api/job-cards', $this->payload(['issuerCompanyCode' => 'RP']))
            ->assertCreated()->assertJsonPath('data.id', 'RP-2026-12-000001')
            ->assertJsonPath('data.issuerCompanyName', 'Rohan Printers');
        foreach ([['HM', 'H & M'], ['DA', 'Daynamites'], ['CP', 'Castle Printers']] as [$code, $name]) {
            $this->postJson('/api/job-cards', $this->payload(['issuerCompanyCode' => $code]))
                ->assertCreated()->assertJsonPath('data.id', $code.'-2026-12-000001')
                ->assertJsonPath('data.issuerCompanyName', $name);
        }
        $firstVictoriaCard = $this->postJson('/api/job-cards', $this->payload(['issuerCompanyCode' => 'VA']))
            ->assertCreated()->assertJsonPath('data.id', 'VA-2026-12-000002');

        $this->patchJson('/api/job-cards/'.$firstVictoriaCard->json('data.id'), ['status' => 'Completed'])
            ->assertOk()->assertJsonPath('data.id', 'VA-2026-12-000002')
            ->assertJsonPath('data.issuerCompanyCode', 'VA');
        $this->patchJson('/api/job-cards/'.$firstVictoriaCard->json('data.id'), ['issuerCompanyCode' => 'RP'])
            ->assertUnprocessable()->assertJsonValidationErrors('issuerCompanyCode');

        $this->travelTo(CarbonImmutable::parse('2027-01-01 00:01:00', 'Asia/Karachi'));
        $this->postJson('/api/job-cards', $this->payload(['issuerCompanyCode' => 'VA']))
            ->assertCreated()->assertJsonPath('data.id', 'VA-2027-01-000001');
    }

    public function test_failed_job_card_insert_does_not_consume_a_company_sequence(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 10:00:00', 'Asia/Karachi'));
        $this->actingAs(User::factory()->create());
        $collisionId = DB::table('job_cards')->insertGetId([
            'job_card_number' => 'VA-2026-12-000001',
            'job_card_person' => 'Historical Person',
            'card_date' => '2026-12-01',
            'paper' => 'Kraft',
            'card_size' => '2 x 4 in',
            'sheet_quantity' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/job-cards', $this->payload())->assertInternalServerError();
        $this->assertDatabaseCount('job_card_number_sequences', 0);

        DB::table('job_cards')->where('id', $collisionId)->update(['job_card_number' => 'VA-JC-HISTORICAL']);
        $this->postJson('/api/job-cards', $this->payload())
            ->assertCreated()->assertJsonPath('data.id', 'VA-2026-12-000001');
    }

    public function test_company_code_is_validated_and_legacy_api_requests_default_to_victoria_apparel(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 10:00:00', 'Asia/Karachi'));
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/job-cards', $this->payload(['issuerCompanyCode' => 'ZZ']))
            ->assertUnprocessable()->assertJsonValidationErrors('issuerCompanyCode');
        $payload = $this->payload();
        unset($payload['issuerCompanyCode']);
        $this->postJson('/api/job-cards', $payload)->assertCreated()
            ->assertJsonPath('data.id', 'VA-2026-12-000001')
            ->assertJsonPath('data.issuerCompanyName', 'Victoria Apparel');
    }

    public function test_po_fields_are_nullable_and_po_quantity_is_validated_as_a_non_negative_integer(): void
    {
        $this->actingAs(User::factory()->create());
        $payload = $this->payload();
        unset($payload['poNumber'], $payload['poQuantity']);

        $created = $this->postJson('/api/job-cards', $payload)->assertCreated()
            ->assertJsonPath('data.poNumber', '')->assertJsonPath('data.poQuantity', null);
        $cardId = $created->json('data.id');
        $this->assertDatabaseHas('job_cards', ['job_card_number' => $cardId, 'po_number' => null, 'po_quantity' => null]);

        $this->postJson('/api/job-cards', $this->payload(['poQuantity' => 'not numeric']))
            ->assertUnprocessable()->assertJsonValidationErrors('poQuantity');
        $this->postJson('/api/job-cards', $this->payload(['poQuantity' => -1]))
            ->assertUnprocessable()->assertJsonValidationErrors('poQuantity');
        $this->postJson('/api/job-cards', $this->payload(['poNumber' => ['invalid']]))
            ->assertUnprocessable()->assertJsonValidationErrors('poNumber');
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
            ->assertJsonPath('data.issuerCompanyName', 'Victoria Apparel')
            ->assertJsonPath('data.issuerCompanyCode', 'VA')
            ->assertJsonPath('data.paper', 'Kraft Card')
            ->assertJsonPath('data.dieCutting', true)
            ->assertJsonPath('data.machineMan', 'Usman Ali')
            ->assertJsonPath('data.press', 'GTO-52')
            ->assertJsonPath('data.foil', true)
            ->assertJsonPath('data.emboss', false)
            ->assertJsonPath('data.poNumber', 'PO-VA-1200')
            ->assertJsonPath('data.poQuantity', 1200)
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
            'poNumber' => 'PO-UPDATED-42',
            'poQuantity' => 2400,
        ])
            ->assertOk()->assertJsonPath('data.status', 'In Progress')->assertJsonPath('data.dcNumber', 'DC-26-04')
            ->assertJsonPath('data.paper', 'Kraft Card')->assertJsonPath('data.machineMan', 'Hassan Shah')
            ->assertJsonPath('data.press', 'GTO-52')->assertJsonPath('data.foil', true)->assertJsonPath('data.emboss', true)
            ->assertJsonPath('data.remarks', 'Deliver the approved sample with this batch.')
            ->assertJsonPath('data.poNumber', 'PO-UPDATED-42')
            ->assertJsonPath('data.poQuantity', 2400);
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

    public function test_search_matches_job_number_company_person_and_po_number(): void
    {
        $this->actingAs(User::factory()->create());
        $sara = JobCardPerson::query()->create(['name' => 'Sara Khan', 'status' => 'active']);
        $bilal = JobCardPerson::query()->create(['name' => 'Bilal', 'status' => 'active']);
        $target = $this->createCard(['jobCardPersonId' => $sara->id, 'companyName' => 'Morrow Studio', 'poNumber' => 'PO-TARGET-883']);
        $this->createCard(['jobCardPersonId' => $bilal->id, 'companyName' => 'Other Co.']);

        $this->getJson('/api/job-cards?search='.urlencode($target->job_card_number))->assertJsonCount(1, 'data');
        $this->getJson('/api/job-cards?search=Morrow')->assertJsonCount(1, 'data')->assertJsonPath('data.0.companyName', 'Morrow Studio');
        $this->getJson('/api/job-cards?search=Sara')->assertJsonCount(1, 'data')->assertJsonPath('data.0.jobCardPerson', 'Sara Khan');
        $this->getJson('/api/job-cards?search=PO-TARGET-883')->assertJsonCount(1, 'data')->assertJsonPath('data.0.poNumber', 'PO-TARGET-883');
    }

    public function test_historical_suggestions_are_field_specific_case_insensitive_and_rank_prefix_matches_first(): void
    {
        $this->actingAs(User::factory()->create());
        $this->createCard(['companyName' => 'Client One', 'remarks' => 'As per sample']);
        $this->createCard(['companyName' => 'Client Two', 'remarks' => 'AS PER SAMPLE']);
        $this->createCard(['companyName' => 'Client Three', 'remarks' => 'Great as sample']);
        $this->createCard(['companyName' => 'Client Four', 'remarks' => 'Great as sample']);
        $this->createCard(['companyName' => 'Client Five', 'remarks' => 'Great as sample']);

        $this->getJson('/api/job-card-suggestions?field=remarks&search=AS')
            ->assertOk()->assertJsonPath('success', true)->assertJsonCount(2, 'data');
        $suggestions = $this->getJson('/api/job-card-suggestions?field=remarks&search=AS')->json('data');
        $this->assertSame('as per sample', mb_strtolower($suggestions[0]));
        $this->assertSame('great as sample', mb_strtolower($suggestions[1]));

        $this->getJson('/api/job-card-suggestions?field=companyName&search=sample')
            ->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/job-card-suggestions?field=notAField&search=sample')
            ->assertUnprocessable()->assertJsonValidationErrors('field');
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
