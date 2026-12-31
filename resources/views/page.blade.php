@extends('layouts.app')

@section('title', $page->title . ' | Heroes Station')
@if ($text = Str::limit(Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', $page->{'content_' . Lang::getLocale()})))), 157))
@section('meta_description', $text)
@endif

@section('content')
<div class="container">
   {!! $page->{"content_".Lang::getLocale()} !!}
</div>
@endsection