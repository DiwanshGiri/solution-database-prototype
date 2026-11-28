<?php

namespace Tests\Unit;

use App\Models\Kpi;
use App\Models\Problem;
use App\Services\KpiSuggestionService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class KpiSuggestionServiceTest extends TestCase
{
    public function test_it_returns_only_kpis_relevant_to_the_selected_problem(): void
    {
        $sales = new Problem(['name' => 'Sales process']); $sales->id = 1;
        $brand = new Problem(['name' => 'Brand awareness']); $brand->id = 2;
        $salesGrowth = new Kpi(['name' => 'Sales growth']); $salesGrowth->setRelation('problems', collect([$sales]));
        $visitorGrowth = new Kpi(['name' => 'Visitor growth']); $visitorGrowth->setRelation('problems', collect([$brand]));
        $suggestions = (new KpiSuggestionService)->forProblem(new Collection([$salesGrowth, $visitorGrowth]), 1);
        $this->assertCount(1, $suggestions);
        $this->assertSame('Sales growth', $suggestions->first()->name);
    }
}
