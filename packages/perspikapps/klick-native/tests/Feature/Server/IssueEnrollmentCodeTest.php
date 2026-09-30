<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\KlickNative\Actions\IssueEnrollmentCode;
use Perspikapps\KlickNative\Models\EnrollmentCode;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('issues a single-use code and stores only its hash', function () {
    $subject = User::factory()->create();

    $issued = app(IssueEnrollmentCode::class)->handle($subject, ['native:test'], teamId: 7, createdBy: $subject->id);

    expect($issued->code)->toMatch('/^[0-9A-HJKMNP-TV-Z]{10}$/')
        ->and($issued->formatted())->toBe(substr($issued->code, 0, 5).'-'.substr($issued->code, 5))
        ->and($issued->model->code_hash)->toBe(EnrollmentCode::hashCode($issued->code))
        ->and($issued->model->code_hash)->not->toContain($issued->code)
        ->and($issued->model->code_hint)->toBe(substr($issued->code, -4))
        ->and($issued->model->team_id)->toBe(7)
        ->and($issued->model->abilities)->toBe(['native:test'])
        ->and($issued->model->expires_at->isFuture())->toBeTrue()
        ->and($issued->model->subject->is($subject))->toBeTrue();
});

it('renders a scannable deep link as inline svg', function () {
    $issued = app(IssueEnrollmentCode::class)->handle(User::factory()->create(), ['native:test']);

    expect($issued->deepLink())->toBe("flekskit://app/klick-native/enroll?c={$issued->code}")
        ->and($issued->qrSvg())->toStartWith('<svg')->not->toContain('<?xml');
});

it('normalizes codes typed by humans', function () {
    expect(EnrollmentCode::normalize(' abcde-fghjk '))->toBe('ABCDEFGHJK')
        ->and(EnrollmentCode::hashCode('abcde fghjk'))->toBe(EnrollmentCode::hashCode('ABCDE-FGHJK'))
        ->and(EnrollmentCode::normalize('o0-il'))->toBe('0011');
});

it('honours a custom lifetime', function () {
    $issued = app(IssueEnrollmentCode::class)->handle(User::factory()->create(), [], ttlHours: 1);

    expect($issued->model->expires_at->diffInMinutes(now(), true))->toBeLessThanOrEqual(60);
});
