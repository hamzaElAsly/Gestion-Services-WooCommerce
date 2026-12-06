@extends('layouts.app')
@section('title', 'Nouvelle facture')
@section('page-title', 'Factures')
@section('content')
@php($facture = null)
@include('factures._form')
@endsection
