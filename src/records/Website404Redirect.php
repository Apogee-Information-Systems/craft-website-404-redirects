<?php

namespace Apogee\Website404Redirects\records;

use craft\db\ActiveRecord;

/**
 * @property int $id
 * @property string $path
 * @property int $hitCount
 * @property string|null $firstSeenAt
 * @property string|null $lastSeenAt
 * @property string|null $redirectTo
 * @property int $redirectStatus
 * @property bool $isIgnored
 * @property string|null $notes
 * @property string|null $lastReferer
 * @property int|null $createdBy
 * @property int|null $updatedBy
 * @property string $dateCreated
 * @property string $dateUpdated
 * @property string $uid
 */
class Website404Redirect extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%website_404_redirects}}';
    }

    public function hasActiveRedirect(): bool
    {
        return !$this->isIgnored && $this->redirectTo !== null && trim((string)$this->redirectTo) !== '';
    }
}
