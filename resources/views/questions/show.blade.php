@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h2 class="my-0">{{ $question->title }}</h2>
                        <div class="ml-auto">
                            <a href="{{ route('questions.index') }}" class="btn btn-outline-secondary">Back to Forum</a>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <p class="text-muted">
                        Asked by <strong>{{ $question->user->name }}</strong>
                        <small>{{ $question->created_date }}</small>
                    </p>

                    <hr>

                    <div class="question-body">
                        {!! nl2br(e($question->body)) !!}
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
