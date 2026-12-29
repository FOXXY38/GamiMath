@if (session('berjaya'))
    <div role="status" class="alert alert-success mb-5">{{ session('berjaya') }}</div>
@endif
@if (session('ralat'))
    <div role="alert" class="alert alert-error mb-5">{{ session('ralat') }}</div>
@endif
