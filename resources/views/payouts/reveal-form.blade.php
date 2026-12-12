<details>
    <summary>View bank details</summary>
    <form method="POST" action="{{ route('admin.payout-accounts.details', $teacherId) }}">
        @csrf
        <input type="hidden" name="version" value="{{ $accountVersion }}">
        <label>Admin password <input type="password" name="current_password" autocomplete="current-password" required></label>
        <button type="submit">Show details</button>
    </form>
</details>
