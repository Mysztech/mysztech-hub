@extends('landing.layout')

@section('title', 'Modern POS System for Your Business')

@section('description', 'MTS POS - Streamline sales, manage inventory, and grow your business with our comprehensive Point of Sale solution.')

@section('content')
    @include('landing.sections.hero')
    @include('landing.sections.features')
    @include('landing.sections.how-it-works')
    @include('landing.sections.faq')
    @include('landing.sections.contact')
    @include('landing.sections.cta')
@endsection
