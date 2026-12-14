@php($categoryAtVisit = $record->categoryAtVisit())

@if ($categoryAtVisit === 'anak')
    @include('pages.records._pediatric_form')
@else
    @include('pages.records._adult_form')
@endif
