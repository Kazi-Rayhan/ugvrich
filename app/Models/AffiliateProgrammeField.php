<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;

/**
 * One question on a programme's lead form. Labels are English with a `_bn`
 * twin. What a partner answers is kept on the lead (see answerFor()), so
 * changing or removing a field later never rewrites old leads.
 */
class AffiliateProgrammeField extends Model
{
    use HasTranslations;

    public const TEXT = 'text';

    public const TEXTAREA = 'textarea';

    public const NUMBER = 'number';

    public const DATE = 'date';

    public const FILE = 'file';

    public const IMAGE = 'image';

    public const TYPES = [self::TEXT, self::TEXTAREA, self::NUMBER, self::DATE, self::FILE, self::IMAGE];

    /** Documents a file field takes; images go through the image type. */
    public const FILE_TYPES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'jpg', 'jpeg', 'png', 'webp'];

    public const IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'webp'];

    /** Upload ceilings in kilobytes. */
    public const FILE_MAX_KB = 10240;

    public const IMAGE_MAX_KB = 5120;

    protected array $translatable = ['label', 'help'];

    protected $fillable = ['type', 'label', 'label_bn', 'help', 'help_bn', 'is_required', 'position'];

    protected $casts = ['is_required' => 'boolean', 'position' => 'integer'];

    public function programme(): BelongsTo
    {
        return $this->belongsTo(AffiliateProgramme::class, 'programme_id');
    }

    public function isUpload(): bool
    {
        return in_array($this->type, [self::FILE, self::IMAGE], true);
    }

    /** The input's name in a lead form: answers[12]. */
    public function inputName(): string
    {
        return 'answers['.$this->id.']';
    }

    /** The validation key: answers.12. */
    public function ruleKey(): string
    {
        return 'answers.'.$this->id;
    }

    /** @return array<int, string> */
    public function rules(): array
    {
        $presence = $this->is_required ? 'required' : 'nullable';

        return match ($this->type) {
            self::TEXT => [$presence, 'string', 'max:255'],
            self::TEXTAREA => [$presence, 'string', 'max:5000'],
            self::NUMBER => [$presence, 'numeric', 'min:-999999999999', 'max:999999999999'],
            self::DATE => [$presence, 'date'],
            self::FILE => [$presence, 'file', 'max:'.self::FILE_MAX_KB, 'mimes:'.implode(',', self::FILE_TYPES)],
            self::IMAGE => [$presence, 'image', 'max:'.self::IMAGE_MAX_KB, 'mimes:'.implode(',', self::IMAGE_TYPES)],
        };
    }

    /** The accept attribute for upload inputs. */
    public function accept(): ?string
    {
        return match ($this->type) {
            self::FILE => '.'.implode(',.', self::FILE_TYPES),
            self::IMAGE => 'image/jpeg,image/png,image/webp',
            default => null,
        };
    }

    /**
     * What a lead keeps for this field: the label and type it was asked with,
     * and the value. Uploads are stored privately and kept as a file record.
     *
     * @return array{label: string, label_bn: ?string, type: string, value: mixed}|null null when left empty
     */
    public function answerFor(mixed $value, int $affiliateId): ?array
    {
        if ($value === null || $value === '' || ($this->isUpload() && ! $value instanceof UploadedFile)) {
            return null;
        }

        if ($value instanceof UploadedFile) {
            $value = [
                'path' => $value->store('affiliate/leads/'.$affiliateId, 'local'),
                'name' => mb_substr($value->getClientOriginalName(), 0, 150),
                'size' => $value->getSize(),
                'mime' => $value->getMimeType(),
            ];
        } elseif ($this->type === self::NUMBER) {
            $value = $value + 0;
        } elseif (is_string($value)) {
            $value = trim($value);
        }

        return [
            'label' => $this->inLocale('label', 'en'),
            'label_bn' => $this->getRawOriginal('label_bn'),
            'type' => $this->type,
            'value' => $value,
        ];
    }
}
