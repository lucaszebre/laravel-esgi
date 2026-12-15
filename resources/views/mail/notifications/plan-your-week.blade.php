<x-mail::message>
# Plan your week!

Hello {{ $notifiable->name }},

You haven't planned any meals for next week yet.

Next week runs from **{{ $weekStart->format('d/m/Y') }}** to **{{ $weekEnd->format('d/m/Y') }}**.

Take a few minutes to organize your meals and make your week easier.

<x-mail::button :url="url('/')">
Visit the website
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>