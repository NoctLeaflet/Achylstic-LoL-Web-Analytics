<?php

namespace App\Services\Member;

use App\Models\Member;
use App\Models\MemberCollectible;
use App\Services\Gacha\Gacha;
use App\Services\Riot\DataDragonService;

/**
 * The look of a member: a profile icon (the small picture) and a banner (the wide picture on the
 * profile). Both must be something the member owns: the starter icons or a gacha result.
 * With no choice the letter avatar and the gradient show.
 */
final class Avatars
{
    public const ICON = 'icon';

    public function __construct(
        private readonly DataDragonService $ddragon,
        private readonly Gacha $gacha,
    ) {}

    /** The image URL of a member's icon, or null for the letter avatar. */
    public function url(?Member $member): ?string
    {
        if ($member === null || $member->avatar_type !== self::ICON || $member->avatar_ref === null) {
            return null;
        }

        return $this->ddragon->profileIcon((int) $member->avatar_ref);
    }

    /** The image URL of a member's profile banner, or null for the gradient. */
    public function bannerUrl(?Member $member): ?string
    {
        if ($member === null || $member->banner_ref === null) {
            return null;
        }

        [$file, $skin] = $this->gacha->splitBanner($member->banner_ref);

        return $file === null ? null : $this->ddragon->championSplashSkin($file, $skin);
    }

    /** The name of the chosen banner (such as "Dynasty Ahri"), or null. */
    public function bannerName(?Member $member): ?string
    {
        if ($member === null || $member->banner_ref === null) {
            return null;
        }

        $name = MemberCollectible::where('member_id', $member->id)->where('kind', MemberCollectible::BANNER)->where('ref', $member->banner_ref)->value('name');

        return $name ?: $this->gacha->splitBanner($member->banner_ref)[0];
    }

    /**
     * Saves an icon the member owns; false when they do not own it. Type "none" goes back to the letter.
     */
    public function choose(Member $member, string $type, ?string $ref): bool
    {
        if ($type === 'none') {
            $member->forceFill(['avatar_type' => null, 'avatar_ref' => null])->save();

            return true;
        }

        $ref = (string) $ref;

        if ($type !== self::ICON || ! ctype_digit($ref) || ! $this->gacha->owns($member, MemberCollectible::ICON, (string) (int) $ref)) {
            return false;
        }

        $member->forceFill(['avatar_type' => self::ICON, 'avatar_ref' => (string) (int) $ref])->save();

        return true;
    }

    /** Saves a banner the member owns; null as $ref goes back to the gradient. False when they do not own it. */
    public function chooseBanner(Member $member, ?string $ref): bool
    {
        if ($ref === null || $ref === '') {
            $member->forceFill(['banner_ref' => null])->save();

            return true;
        }

        if (! $this->gacha->owns($member, MemberCollectible::BANNER, $ref)) {
            return false;
        }

        $member->forceFill(['banner_ref' => $ref])->save();

        return true;
    }
}
