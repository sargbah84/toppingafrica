{{-- "Apply" only when the form is actually open to this user; otherwise point
     pending/declined applicants at their status, and show nothing once revoked. --}}
@php($latestApplication = auth()->user()->latestContributorApplication())
@if (auth()->user()->canApplyAsContributor())
    <a href="{{ route('contributor.apply') }}" class="text-sm font-semibold text-primary hover:underline">Apply to be a contributor →</a>
@elseif (in_array($latestApplication?->status, ['pending', 'declined'], true))
    <a href="{{ route('contributor.apply') }}" class="text-sm font-semibold text-primary hover:underline">Contributor application status →</a>
@endif
