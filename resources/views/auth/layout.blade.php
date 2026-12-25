@extends('shablon.layout')

@section('asosiy_qism')

<div class="container py-4" style="max-width: 620px">

    @if (session('status'))
        <div class="alert alert-info">
            {{ __(session('status')) }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ __($error) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body p-4">
            @yield('auth_content')
        </div>
    </div>

</div>

@endsection