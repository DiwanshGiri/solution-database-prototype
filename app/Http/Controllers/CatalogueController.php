<?php

namespace App\Http\Controllers;

use App\Models\ {
    ConsultingCase, Kpi, Offer, Problem, Solution, Tag}
    ;
    use Illuminate\Http\Request;

    class CatalogueController extends Controller {
        public function index( Request $request ) {
            $problems = Problem::with( 'solutions' )->orderBy( 'name' )->get();
            $solutions = Solution::with( 'problems' )->orderBy( 'name' )->get();
            $tags = Tag::orderBy( 'name' )->get();
            $kpis = Kpi::with( 'problems' )->orderBy( 'name' )->get();
            $cases = ConsultingCase::with( [ 'problem', 'solution', 'kpi' ] )->latest()->get();
            $selectedProblem = $request->integer( 'problem' );
            $selectedSolution = $request->integer( 'solution' );
            $availableSolutions = $selectedProblem ? Problem::find( $selectedProblem )?->solutions()->orderBy( 'name' )->get() ?? collect() : $solutions;
            $offers = $selectedSolution ? Offer::with( 'tags' )->whereHas( 'solutions', fn ( $query ) => $query->where( 'solutions.id', $selectedSolution ) )->orderBy( 'name' )->get() : collect();
            $allOffers = Offer::with( [ 'solutions', 'tags' ] )->orderBy( 'name' )->get();
            $recommendedKpis = $selectedProblem ? $kpis->filter( fn ( $kpi ) => $kpi->problems->contains( 'id', $selectedProblem ) )->values() : collect();
            return view( 'catalogue.index', compact( 'problems', 'solutions', 'tags', 'kpis', 'cases', 'selectedProblem', 'selectedSolution', 'availableSolutions', 'offers', 'allOffers', 'recommendedKpis' ) );
        }

        public function storeProblem( Request $request ) {
            Problem::create( $request->validate( [ 'name'=>'required|max:255', 'description'=>'nullable' ] ) );
            return back()->with( 'success', 'Problem added to the catalogue.' );
        }

        public function updateProblem( Request $request, Problem $problem ) {
            $problem->update( $request->validate( [ 'name'=>'required|max:255', 'description'=>'nullable' ] ) );
            return back()->with( 'success', 'Problem updated.' );
        }

        public function destroyProblem( Problem $problem ) {
            $problem->delete();
            return back()->with( 'success', 'Problem removed. Related solutions and offers remain available.' );
        }

        public function storeSolution( Request $request ) {
            $data = $this->solutionData( $request );
            $solution = Solution::create( $data );
            $solution->problems()->sync( $data[ 'problem_ids' ] );
            return back()->with( 'success', 'Solution approach added.' );
        }

        public function updateSolution( Request $request, Solution $solution ) {
            $data = $this->solutionData( $request );
            $solution->update( $data );
            $solution->problems()->sync( $data[ 'problem_ids' ] );
            return back()->with( 'success', 'Solution approach updated.' );
        }

        public function destroySolution( Solution $solution ) {
            $solution->delete();
            return back()->with( 'success', 'Solution removed. Products and services remain available.' );
        }

        public function storeOffer( Request $request ) {
            $data = $this->offerData( $request );
            $offer = Offer::create( $data );
            $this->syncOfferRelations( $offer, $data );
            return back()->with( 'success', 'Product or service added.' );
        }

        public function updateOffer( Request $request, Offer $offer ) {
            $data = $this->offerData( $request );
            $offer->update( $data );
            $this->syncOfferRelations( $offer, $data );
            return back()->with( 'success', 'Product or service updated.' );
        }

        public function destroyOffer( Offer $offer ) {
            $offer->delete();
            return back()->with( 'success', 'Product or service removed.' );
        }

        public function storeKpi( Request $request ) {
            $data = $request->validate( [ 'name'=>'required|max:255', 'description'=>'nullable', 'problem_ids'=>'nullable|array', 'problem_ids.*'=>'exists:problems,id' ] );
            $kpi = Kpi::firstOrCreate( [ 'name'=>$data[ 'name' ] ], [ 'description'=>$data[ 'description' ] ] );
            $kpi->problems()->sync( $data[ 'problem_ids' ] ?? [] );
            return back()->with( 'success', 'KPI added and connected to relevant problems.' );
        }

        public function destroyKpi( Kpi $kpi ) {
            $kpi->delete();
            return back()->with( 'success', 'KPI removed.' );
        }

        public function storeCase( Request $request ) {
            $data = $request->validate( [ 'client_name'=>'required|max:255', 'need_summary'=>'required', 'problem_id'=>'nullable|exists:problems,id', 'solution_id'=>'nullable|exists:solutions,id', 'kpi_id'=>'required|exists:kpis,id' ] );
            ConsultingCase::create( $data );
            return back()->with( 'success', 'Consulting case saved with one KPI.' );
        }

        public function destroyCase( ConsultingCase $case ) {
            $case->delete();
            return back()->with( 'success', 'Consulting case removed.' );
        }

        private function solutionData( Request $request ): array {
            return $request->validate( [ 'name'=>'required|max:255', 'description'=>'nullable', 'problem_ids'=>'required|array', 'problem_ids.*'=>'exists:problems,id' ] );
        }

        private function offerData( Request $request ): array {
            return $request->validate( [ 'name'=>'required|max:255', 'type'=>'required|in:product,service,approach', 'description'=>'nullable', 'url'=>'nullable|url', 'solution_ids'=>'required|array', 'solution_ids.*'=>'exists:solutions,id', 'tags'=>'nullable|string' ] );
        }

        private function syncOfferRelations( Offer $offer, array $data ): void {
            $offer->solutions()->sync( $data[ 'solution_ids' ] );
            $tagIds = collect( explode( ',', $data[ 'tags' ] ?? '' ) )->map( fn( $tag )=>trim( $tag ) )->filter()->map( fn( $tag )=>Tag::firstOrCreate( [ 'name'=>$tag ] )->id );
            $offer->tags()->sync( $tagIds );
        }
    }
