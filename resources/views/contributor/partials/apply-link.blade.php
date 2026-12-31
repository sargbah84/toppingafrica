{{-- "Apply" only when the form is actually open to this user; otherwise point
     pending/declined applicants at their status, and show nothing once revoked.
     Creators aren't invited to apply; they publish from their creator page. --}}
@php($latestApplication = auth()->user()->latestContributorApplication())
@if (auth()->user()->canApplyAsContributor() && ! auth()->user()->hasRole('creator'))
    <a href="{{ route('contributor.apply') }}" class="text-sm font-semibold text-primary hover:underline">Apply to be a contributor →</a>
@elseif (in_array($latestApplication?->status, ['pending', 'declined'], true))
    <a href="{{ route('contributor.apply') }}" class="text-sm font-semibold text-primary hover:underline">Contributor application status →</a>
@endif
