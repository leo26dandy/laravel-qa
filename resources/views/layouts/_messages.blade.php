@if (session('success'))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
        <div class="rounded-md bg-green-100 border border-green-300 text-green-800 px-4 py-3" role="alert">
            <strong>Success!</strong> {{ session('success') }}
        </div>
    </div>
@endif
