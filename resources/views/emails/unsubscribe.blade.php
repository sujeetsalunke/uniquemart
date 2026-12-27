<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="referrer" content="no-referrer"><title>Email preferences</title></head>
<body>
    <h1>{{ ($optIn ?? false) ? 'Confirm marketing emails' : 'Unsubscribe from marketing emails' }}</h1>
    <form method="POST" action="{{ $action }}">
        @csrf
        <button type="submit">{{ ($optIn ?? false) ? 'Confirm opt-in' : 'Confirm unsubscribe' }}</button>
    </form>
</body>
</html>
