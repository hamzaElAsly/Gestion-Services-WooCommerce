@extends('layouts.app')
@section('title', 'Nouvelle vente')
@section('page-title', 'Ventes')
@section('content')
@php($vente = null)
@include('vente._form')
@endsection
