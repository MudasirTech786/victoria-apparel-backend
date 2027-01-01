<?php

namespace Tests\Feature;

use App\Models\JobCard;
use App\Models\JobCardPerson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobCardPersonApiTest extends TestCase
{
    use RefreshDatabase;

    private function cardPayload(int $personId, array $overrides = []): array
    {
        return array_replace([
            'jobCardPersonId' => $personId,
            'companyName' => 'Northline Denim Co.',
            'cardDate' => '2026-12-28',
            'paper' => 'Kraft Card',
            'cardSize' => '2 x 4 in',
            'tagQuantity' => 1200,
            'sheetQuantity' => '150',
        ], $overrides);
    }

    public function test_initial_people_seed_is_idempotent(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(8, JobCardPerson::query()->where('status', 'active')->count());
        $this->assertSame(1, JobCardPerson::query()->whereRaw('LOWER(name) = ?', ['atif butt'])->count());
    }

    public function test_people_crud_search_status_and_duplicate_validation(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/job-card-persons', ['name' => '  Aisha Noor  '])->assertCreated()->assertJsonPath('data.name', 'Aisha Noor');
        $person = JobCardPerson::query()->where('name', 'Aisha Noor')->firstOrFail();
        $this->postJson('/api/job-card-persons', ['name' => 'aISHA nOOR'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->getJson('/api/job-card-persons?search=Aisha')->assertOk()->assertJsonPath('data.0.id', $person->id);
        $this->patchJson('/api/job-card-persons/'.$person->id, ['status' => 'inactive'])->assertOk()->assertJsonPath('data.status', 'inactive');
        $this->getJson('/api/job-card-persons?status=inactive')->assertOk()->assertJsonPath('data.0.id', $person->id);
        $this->putJson('/api/job-card-persons/'.$person->id, ['name' => 'Aisha Noor Updated', 'status' => 'active'])->assertOk()->assertJsonPath('data.name', 'Aisha Noor Updated');
    }

    public function test_reactivating_a_duplicate_name_is_rejected_and_unassociated_people_can_be_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $active = JobCardPerson::query()->create(['name' => 'Mariam Khalid', 'status' => 'active']);
        $inactive = JobCardPerson::query()->create(['name' => 'Mariam Khalid', 'status' => 'inactive']);

        $this->patchJson('/api/job-card-persons/'.$inactive->id, ['status' => 'active'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->deleteJson('/api/job-card-persons/'.$inactive->id)->assertOk();
        $this->assertSoftDeleted('job_card_persons', ['id' => $inactive->id]);
        $this->assertDatabaseHas('job_card_persons', ['id' => $active->id, 'active_name_key' => 'mariam khalid']);
        $deleted = JobCardPerson::query()->create(['name' => 'Same Name', 'status' => 'active']);
        $this->deleteJson('/api/job-card-persons/'.$deleted->id)->assertOk();
        $this->postJson('/api/job-card-persons', ['name' => 'same name'])->assertCreated();
    }

    public function test_job_card_requires_active_person_and_preserves_reassignment(): void
    {
        $this->actingAs(User::factory()->create());
        $first = JobCardPerson::query()->where('status', 'active')->firstOrFail();
        $second = JobCardPerson::query()->where('status', 'active')->whereKeyNot($first->id)->firstOrFail();
        $created = $this->postJson('/api/job-cards', $this->cardPayload($first->id))->assertCreated()
            ->assertJsonPath('data.jobCardPersonId', $first->id)->assertJsonPath('data.jobCardPerson', $first->name);
        $id = $created->json('data.id');
        $this->patchJson('/api/job-cards/'.$id, ['jobCardPersonId' => $second->id])->assertOk()
            ->assertJsonPath('data.jobCardPersonId', $second->id)->assertJsonPath('data.jobCardPerson', $second->name);

        $this->patchJson('/api/job-card-persons/'.$first->id, ['status' => 'inactive'])->assertOk();
        $this->postJson('/api/job-cards', $this->cardPayload($first->id))->assertUnprocessable()->assertJsonValidationErrors('jobCardPersonId');
    }

    public function test_person_history_filters_by_association_date_search_and_pagination(): void
    {
        $this->actingAs(User::factory()->create());
        $person = JobCardPerson::query()->where('status', 'active')->firstOrFail();
        $other = JobCardPerson::query()->where('status', 'active')->whereKeyNot($person->id)->firstOrFail();
        $this->postJson('/api/job-cards', $this->cardPayload($person->id, ['companyName' => 'Morrow Studio', 'cardDate' => '2026-12-20', 'poNumber' => 'PO-HISTORY-1', 'poQuantity' => 450]))->assertCreated();
        $this->postJson('/api/job-cards', $this->cardPayload($person->id, ['companyName' => 'Northline Denim', 'cardDate' => '2026-12-28']))->assertCreated();
        $this->postJson('/api/job-cards', $this->cardPayload($other->id, ['companyName' => 'Morrow Studio', 'cardDate' => '2026-12-28']))->assertCreated();

        $this->getJson('/api/job-card-persons/'.$person->id.'/job-cards?date_from=2026-12-25&date_to=2026-12-31&search=Northline&per_page=1')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.companyName', 'Northline Denim')
            ->assertJsonPath('data.0.jobCardPersonId', $person->id);
        $this->getJson('/api/job-card-persons/'.$person->id.'/job-cards?search=Morrow')
            ->assertOk()->assertJsonPath('data.0.poNumber', 'PO-HISTORY-1')->assertJsonPath('data.0.poQuantity', 450)
            ->assertJsonPath('data.0.issuerCompanyName', 'Victoria Apparel')
            ->assertJsonPath('data.0.issuerCompanyCode', 'VA');
        $this->getJson('/api/job-card-persons/'.$person->id)->assertOk()->assertJsonPath('data.jobCardCount', 2);
        $this->getJson('/api/job-card-persons/'.$person->id.'/job-cards?per_page=1')
            ->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('meta.last_page', 2)->assertJsonCount(1, 'data');
    }

    public function test_deletion_is_blocked_for_any_associated_card_and_never_cascades(): void
    {
        $this->actingAs(User::factory()->create());
        $person = JobCardPerson::query()->where('status', 'active')->firstOrFail();
        $card = JobCard::query()->create([
            'job_card_person_id' => $person->id,
            'job_card_person' => $person->name,
            'card_date' => '2026-12-28', 'paper' => 'Kraft', 'card_size' => '2x4', 'sheet_quantity' => 10,
            'job_card_number' => 'VA-JC-1',
        ]);

        $this->deleteJson('/api/job-card-persons/'.$person->id)->assertStatus(409)->assertJsonFragment(['message' => 'This person cannot be deleted because Job Cards are associated with them. Deactivate the person to preserve their history.']);
        $this->assertDatabaseHas('job_cards', ['id' => $card->id, 'job_card_person_id' => $person->id]);
    }
}
