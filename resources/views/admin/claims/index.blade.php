@extends('layouts.admin')
@section('title', __('claims.book').' · NavegaYA')
@section('content')
<x-admin.page-hero eyebrow="Canales y ventas" title="Libro de Reclamaciones" description="Reclamos y quejas de los viajeros contra cada empresa, con su estado y la respuesta de la empresa." />
@include('claims.panel')
@endsection
