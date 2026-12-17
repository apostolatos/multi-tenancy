<section class="space-y-4 p-6">
    <h1 class="text-xl">Users</h1>
    <a href="{{ route('users.create') }}">Create user</a>
    <ul>@foreach ($users as $user)<li>{{ $user->name }} ({{ $user->email }})</li>@endforeach</ul>
</section>
