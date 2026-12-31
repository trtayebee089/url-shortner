<?php

namespace App\Services\FollowUps;

/**
 * Every follow-up message and its words. A key never changes once customers have received it:
 * the send log and the timing settings refer to it.
 *
 * Placeholders: ":site" everywhere, plus the ones listed per message in PLACEHOLDERS.
 */
final class Messages
{
    /** Label shown in the admin panel. Describes the role, not the day, because the day can be changed. */
    public const LABELS = [
        'unverified_1' => 'Email not confirmed: first reminder',
        'unverified_3' => 'Email not confirmed: second reminder',
        'unverified_7' => 'Email not confirmed: last reminder',
        'no_page_1' => 'Nothing created yet: first reminder',
        'no_page_4' => 'Nothing created yet: second reminder',
        'unpublished_1' => 'Page not published: first reminder',
        'unpublished_3' => 'Page not published: second reminder',
        'page_quiet' => 'Published page has no visitors',
        'checkout_abandoned' => 'Checkout left unfinished',
        'checkout_abandoned_3' => 'Checkout left unfinished: second reminder',
        'payment_incomplete' => 'First payment did not go through',
        'payment_incomplete_3' => 'First payment did not go through: second reminder',
        'payment_failed' => 'Renewal payment failed',
        'plan_ended' => 'Paid plan ended',
    ];

    public const PLACEHOLDERS = [
        'unpublished_1' => ['page'], 'unpublished_3' => ['page'],
        'page_quiet' => ['page', 'page_url', 'days'],
        'checkout_abandoned' => ['plan'], 'checkout_abandoned_3' => ['plan'],
        'payment_incomplete' => ['plan'], 'payment_incomplete_3' => ['plan'],
        'payment_failed' => ['plan'],
        'plan_ended' => ['plan', 'free_plan'],
    ];

    public const TEXTS = [
        'unverified_1' => [
            'subject' => 'Confirm your email to finish setting up :site',
            'heading' => 'One click left',
            'lines' => ['You created a :site account, but your email address is not confirmed yet. Until it is, you cannot build your page or manage links.', 'The button below confirms it. If you cannot find our first email, it may be in your Spam or Promotions folder.'],
            'action' => 'Confirm email address',
            'reason' => 'You are receiving this because this address was used to sign up for :site and has not been confirmed.',
        ],
        'unverified_3' => [
            'subject' => 'Your :site account is still waiting for you',
            'heading' => 'Your account is almost ready',
            'lines' => ['Your :site account is set up, apart from one step: confirming this email address.', 'It takes one click, and then you can create your link in bio page, short links and QR codes.'],
            'action' => 'Confirm email address',
            'reason' => 'You are receiving this because this address was used to sign up for :site and has not been confirmed.',
        ],
        'unverified_7' => [
            'subject' => 'Last reminder: confirm your :site email',
            'heading' => 'Still want your account?',
            'lines' => ['This is our last reminder. Your :site account cannot be used until this email address is confirmed.', 'If you did not sign up, or changed your mind, ignore this email and you will not hear from us again.'],
            'action' => 'Confirm email address',
            'reason' => 'You are receiving this because this address was used to sign up for :site and has not been confirmed.',
        ],
        'no_page_1' => [
            'subject' => 'Your :site page is one step away',
            'heading' => 'Claim your page',
            'lines' => ['Your account is ready, and nothing is on it yet. Pick a username and you get a page that holds every link you want to share, in one place.', 'Most people have a first version live in a few minutes.'],
            'action' => 'Create my page',
            'reason' => 'You are receiving this because you created a :site account and have not created a page or a link yet.',
        ],
        'no_page_4' => [
            'subject' => 'Need a hand getting started on :site?',
            'heading' => 'Start with one link',
            'lines' => ['You have not created anything on :site yet. You do not need a finished page to begin: choose a username, add one link, and publish. You can change everything later.', 'If something got in the way, reply to this email and tell us what happened.'],
            'action' => 'Open my dashboard',
            'reason' => 'You are receiving this because you created a :site account and have not created a page or a link yet.',
        ],
        'unpublished_1' => [
            'subject' => 'Your page @:page is not live yet',
            'heading' => 'Your page is still a draft',
            'lines' => ['You started the page @:page, and it is saved as a draft. Nobody can see it until you publish it.', 'Publishing takes one click, and you can keep editing afterwards.'],
            'action' => 'Publish my page',
            'reason' => 'You are receiving this because you started a page on :site and have not published it.',
        ],
        'unpublished_3' => [
            'subject' => 'Publish @:page when you are ready',
            'heading' => 'Your draft is waiting',
            'lines' => ['Your page @:page is still a draft. It does not have to be perfect to go live: a name, a photo and two or three links are enough.', 'If you are stuck on something, reply to this email and we will help.'],
            'action' => 'Open my page',
            'reason' => 'You are receiving this because you started a page on :site and have not published it.',
        ],
        'page_quiet' => [
            'subject' => 'Your page @:page has not had a visitor yet',
            'heading' => 'Time to share your page',
            'lines' => ['Your page :page_url has been live for :days days and nobody has opened it yet. A page only gets visitors from the places you put its address.', 'Add it to your Instagram, TikTok and YouTube bio, your email signature, and your next post. Your dashboard also has a QR code you can print.'],
            'action' => 'Get my link and QR code',
            'reason' => 'You are receiving this because you published a page on :site.',
        ],
        'checkout_abandoned' => [
            'subject' => 'Your :plan plan is not active yet',
            'heading' => 'You did not finish checking out',
            'lines' => ['You chose the :plan plan on :site and left before paying. Nothing was charged, and your account is still on the free plan.', 'If you still want it, you can pick up where you stopped.'],
            'action' => 'Finish checkout',
            'reason' => 'You are receiving this because you started a checkout on :site.',
        ],
        'checkout_abandoned_3' => [
            'subject' => 'Still thinking about the :plan plan?',
            'heading' => 'Your plan is waiting',
            'lines' => ['A few days ago you started upgrading to the :plan plan and did not finish. Nothing was charged.', 'If a question or a problem with the payment stopped you, reply to this email and we will sort it out. This is our last reminder about it.'],
            'action' => 'See my plan',
            'reason' => 'You are receiving this because you started a checkout on :site.',
        ],
        'payment_incomplete' => [
            'subject' => 'Your payment for the :plan plan did not go through',
            'heading' => 'Your payment was not completed',
            'lines' => ['You subscribed to the :plan plan on :site, but the payment was not completed, so the plan is not active. This usually means your bank asked for a confirmation that was not finished, or the card was declined.', 'You have not been charged. You can try again with the same card or another one.'],
            'action' => 'Try the payment again',
            'reason' => 'You are receiving this because a payment on your :site account was not completed.',
        ],
        'payment_incomplete_3' => [
            'subject' => 'Your :plan plan is still not active',
            'heading' => 'Want to try the payment again?',
            'lines' => ['Your payment for the :plan plan was not completed, and your account is on the free plan. You have not been charged.', 'If the payment keeps failing, reply to this email and tell us what you see. This is our last reminder about it.'],
            'action' => 'Try the payment again',
            'reason' => 'You are receiving this because a payment on your :site account was not completed.',
        ],
        'payment_failed' => [
            'subject' => 'We could not renew your :plan plan',
            'heading' => 'Your renewal payment failed',
            'lines' => ['The payment to renew your :plan plan on :site did not go through, so the features of that plan are paused.', 'Update your card or pay the open invoice in the billing page, and the plan is restored at once.'],
            'action' => 'Update my payment method',
            'reason' => 'You are receiving this because a renewal payment on your :site account failed.',
        ],
        'plan_ended' => [
            'subject' => 'Your :plan plan has ended',
            'heading' => 'You are now on the :free_plan plan',
            'lines' => ['Your :plan plan on :site has ended, and your account moved to the :free_plan plan. Your page and links keep working; the features that came with :plan are switched off.', 'You can come back to :plan at any time, and everything is as you left it.'],
            'action' => 'Choose a plan',
            'reason' => 'You are receiving this because a paid plan on your :site account ended.',
        ],
    ];

    /** One part of a message, with its placeholders filled. */
    public static function line(string $key, string $part, array $replace = []): string
    {
        return self::fill((string) (self::TEXTS[$key][$part] ?? ''), $replace);
    }

    /** @return list<string> */
    public static function lines(string $key, array $replace = []): array
    {
        return array_map(fn (string $line) => self::fill($line, $replace), self::TEXTS[$key]['lines'] ?? []);
    }

    private static function fill(string $text, array $replace): string
    {
        $pairs = [];
        foreach ($replace as $name => $value) {
            if (is_scalar($value)) {
                $pairs[':'.$name] = (string) $value;
            }
        }
        // Longest names first, so ":page_url" is not cut short by ":page".
        uksort($pairs, fn ($a, $b) => strlen($b) <=> strlen($a));

        return strtr($text, $pairs);
    }
}
