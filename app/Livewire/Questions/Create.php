<?php

declare(strict_types=1);

namespace App\Livewire\Questions;

use App\Actions\Channels\CreateChannel;
use App\Actions\Questions\CreateQuestion;
use App\Enums\UserQuestionPreference;
use App\Livewire\Concerns\HasChannelPicker;
use App\Livewire\Concerns\NeedsVerifiedEmail;
use App\Models\Channel;
use App\Models\Question;
use App\Models\User;
use App\Rules\ImageUpload;
use App\Rules\MaxUploads;
use App\Rules\NoBlankCharacters;
use App\Services\ImageProcessor;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use RyanChandler\LaravelCloudflareTurnstile\Rules\Turnstile;

/**
 * @property-read bool $isSharingUpdate
 * @property-read bool $canPoll
 * @property-read bool $canThread
 * @property-read int $maxContentLength
 * @property-read int $maxThreadPosts
 * @property-read bool $needsCaptcha
 * @property-read string $turnstileId
 * @property-read Collection<int, Channel> $availableChannels
 * @property-read Channel|null $selectedChannel
 */
final class Create extends Component
{
    use HasChannelPicker;
    use NeedsVerifiedEmail;
    use WithFileUploads;

    /**
     * The disk to store the images.
     */
    public const ?string IMAGE_DISK = ImageProcessor::DISK;

    /**
     * Max number of posts allowed in a thread.
     */
    public const int MAX_THREAD_POSTS = 10;

    /**
     * Max number of images allowed.
     */
    #[Locked]
    public int $uploadLimit = ImageUpload::MAX_PER_POST;

    /**
     * Max file size allowed, in kilobytes.
     */
    #[Locked]
    public int $maxFileSize = ImageUpload::MAX_KILOBYTES;

    /**
     * The component's user ID.
     */
    #[Locked]
    public ?int $toId = null;

    /**
     * Which question this question is commenting on.
     */
    #[Locked]
    public ?string $parentId = null;

    /**
     * Optional custom draft key.
     */
    #[Locked]
    public ?string $customDraftKey = null;

    /**
     * The component's content.
     */
    public string $content = '';

    /**
     * Additional posts forming a thread, published together with the main post.
     *
     * @var array<int, string>
     */
    public array $threadPosts = [];

    /**
     * Poll state for each additional thread post.
     *
     * @var array<int, array{isPoll: bool, options: array<int, string>, duration: int}>
     */
    public array $threadPolls = [];

    /**
     * Uploaded images.
     *
     * @var array<int, UploadedFile>
     */
    public array $images = [];

    /**
     * Draft key containing images handed off to this composer.
     */
    public ?string $imageSourceDraftKey = null;

    /**
     * The component's anonymously state.
     */
    public bool $anonymously = true;

    /**
     * Whether this is a poll.
     */
    public bool $isPoll = false;

    /**
     * The turnstile response from the client (bound via wire:model).
     */
    public ?string $cfTurnstileResponse = null;

    /**
     * Poll options.
     *
     * @var array<int, string>
     */
    public array $pollOptions = ['', ''];

    /**
     * Poll duration in days.
     */
    public int $pollDuration = 1;

    /**
     * The updated lifecycle hook.
     */
    public function updated(mixed $property, ImageProcessor $imageProcessor): void
    {
        if ($property !== 'images') {
            return;
        }

        if ($this->doesNotHaveVerifiedEmail()) {
            return;
        }

        $this->runImageValidation();
        $this->uploadImages($imageProcessor);
    }

    /**
     * Run image validation rules.
     */
    public function runImageValidation(): void
    {
        if ($this->doesNotHaveVerifiedEmail()) {
            return;
        }

        $this->validate(
            rules: [
                'images' => [
                    'bail',
                    new MaxUploads($this->uploadLimit),
                ],
                'images.*' => ImageUpload::rules(),
            ],
            messages: ImageUpload::messages()
        );
    }

    /**
     * Mount the component.
     */
    public function mount(#[CurrentUser] ?User $user, ?int $channelId = null): void
    {
        if ($user instanceof User) {
            $this->anonymously = $user->prefers_anonymous_questions;
        }

        if ($channelId !== null) {
            $this->channelId = $channelId;
            $this->initialChannelId = $channelId;
        }
    }

    /**
     * Determine if the user is sharing an update.
     */
    #[Computed]
    public function isSharingUpdate(): bool
    {
        return $this->toId === Auth::id();
    }

    /**
     * Determine if the composer allows polls.
     */
    #[Computed]
    public function canPoll(): bool
    {
        return $this->isSharingUpdate || filled($this->parentId);
    }

    /**
     * Determine if the composer can publish a thread of multiple posts.
     */
    #[Computed]
    public function canThread(): bool
    {
        return filled($this->parentId) === false && $this->isSharingUpdate;
    }

    /**
     * Get the maximum number of posts a thread can contain.
     */
    #[Computed]
    public function maxThreadPosts(): int
    {
        return self::MAX_THREAD_POSTS;
    }

    /**
     * Choose appropriate placeholder copy.
     */
    #[Computed]
    public function placeholder(): string
    {
        return match (true) {
            filled($this->parentId) => 'Write a comment...',
            $this->isSharingUpdate() => 'Share an update...',
            default => 'Ask a question...'
        };
    }

    /**
     * Get the maximum content length.
     */
    #[Computed]
    public function maxContentLength(): int
    {
        return $this->isSharingUpdate ? 1000 : 255;
    }

    /**
     * Get the draft key.
     */
    #[Computed]
    public function draftKey(): string
    {
        if ($this->customDraftKey !== null) {
            return $this->customDraftKey;
        }

        return filled($this->parentId)
            ? "reply_{$this->parentId}"
            : 'post_new';
    }

    /**
     * Get the captcha widget ID, restricted to the characters allowed by Turnstile.
     */
    #[Computed]
    public function turnstileId(): string
    {
        $id = $this->draftKey().'_turnstile_'.($this->toId ?? 'global');

        return (string) preg_replace('/[^A-Za-z0-9_]/', '_', $id);
    }

    /**
     * Whether the current acting user should be shown a captcha.
     */
    #[Computed]
    public function needsCaptcha(): bool
    {
        $user = auth()->user();

        return app()->isProduction()
            && $user instanceof User
            && $user->followers()->count() === 0;
    }

    /**
     * Refresh the component.
     */
    #[On([
        'link-settings.updated',
        'question.created',
        'following.updated',
    ])]
    public function refresh(): void
    {
        //
    }

    /**
     * Stores a new question.
     */
    public function store(
        #[CurrentUser] ?User $user,
        CreateQuestion $createQuestion,
        CreateChannel $createChannel,
        ImageProcessor $imageProcessor,
    ): void {
        if (! $user instanceof User) {
            $this->redirectRoute('login', navigate: true);

            return;
        }

        $targetUser = User::findOrFail($this->toId);
        if ($user->isBlocking($targetUser) || $user->isBlockedBy($targetUser)) {
            $this->addError('content', 'You cannot send a question to this user.');

            return;
        }

        if ($this->doesNotHaveVerifiedEmail()) {
            return;
        }

        if (! $this->isSharingUpdate && blank($this->parentId) && $this->toId !== null) {
            $this->authorize('askQuestion', User::query()->findOrFail($this->toId));
        }

        // Treat whitespace-only rows as empty and keep each row's poll state aligned.
        /** @var array<int, array{isPoll: bool, options: array<int, string>, duration: int}> $threadPolls */
        $threadPolls = $this->threadPolls;
        $threadPosts = [];
        $normalizedThreadPolls = [];

        foreach ($this->threadPosts as $index => $post) {
            if (mb_trim($post) === '') {
                continue;
            }

            $threadPosts[] = $post;
            $normalizedThreadPolls[] = $threadPolls[$index] ?? $this->emptyThreadPoll();
        }

        $this->threadPosts = $threadPosts;
        $this->threadPolls = $normalizedThreadPolls;
        $threadPolls = $normalizedThreadPolls;

        /** @var array<string, mixed> $validated */
        $validated = $this->validate($this->validationRules(), [
            'threadPosts.max' => __('A thread can have a maximum of :max extra posts.'),
            'threadPosts.*.min' => __('Each post must be at least 1 character.'),
            'threadPosts.*.max' => __('A post may not be greater than :max characters.'),
        ]);

        // Require captcha for users with zero followers (bot protection).
        if ($this->needsCaptcha) {
            $this->validate([
                'cfTurnstileResponse' => ['required', app(Turnstile::class)],
            ], [
                'cfTurnstileResponse.required' => __('The reCAPTCHA is required.'),
            ]);
        }

        $threadPosts = $this->canThread ? collect($this->threadPosts) : collect();

        // The thread posts are not a database column on questions.
        unset($validated['threadPosts']);

        if (! app()->isLocal() && $user->questionsSent()->where('created_at', '>=', now()->subMinute())->count() >= 3) {
            $this->addError('content', "You can only send 3 {$this->publishableItem()} per minute.");

            return;
        }

        // Each post of a thread counts towards the daily limit.
        if (! app()->isLocal() && $user->questionsSent()->where('created_at', '>=', now()->subDay())->count() + 1 + $threadPosts->count() > 30) {
            $this->addError('content', "You can only send 30 {$this->publishableItem()} per day.");

            return;
        }

        /** @var array<int, string> $validOptions */
        $validOptions = [];

        if ($this->isPoll) {
            if (! $this->canPoll) {
                $this->addError('pollOptions', 'Polls are not allowed when asking a question.');

                return;
            }

            $this->validate([
                'pollDuration' => ['required', 'integer', 'min:1', 'max:7'],
            ]);

            /** @var array<int, string> $validOptions */
            $validOptions = array_filter($this->pollOptions, fn (string $option): bool => mb_trim($option) !== '');

            $hasEmptyOptions = false;
            foreach ($this->pollOptions as $option) {
                if (mb_trim($option) === '') {
                    $hasEmptyOptions = true;
                    break;
                }
            }

            if ($hasEmptyOptions) {
                $this->addError('pollOptions', 'All poll options are required.');

                return;
            }

            foreach ($this->pollOptions as $option) {
                if (mb_strlen($option) > 40) {
                    $this->addError('pollOptions', 'Poll options cannot exceed 40 characters.');

                    return;
                }
            }

            if (count($validOptions) < 2) {
                $this->addError('pollOptions', 'A poll must have at least 2 options.');

                return;
            }

            if (count($validOptions) > 4) {
                $this->addError('pollOptions', 'A poll can have maximum 4 options.');

                return;
            }
        }

        $threadPollOptions = [];
        foreach ($threadPolls as $index => $threadPoll) {
            $threadPollOptions[$index] = $this->validatedPollOptions($threadPoll, "threadPolls.{$index}");

            if ($threadPoll['isPoll'] && $threadPollOptions[$index] === null) {
                return;
            }
        }

        if ($this->isSharingUpdate) {
            $validated['answer_created_at'] = now();
            $validated['answer'] = $validated['content'];
            $validated['content'] = '__UPDATE__';
        }

        if (filled($this->parentId)) {
            $validated['parent_id'] = $this->parentId;
            $validated['root_id'] = Question::whereKey($this->parentId)->value('root_id') ?? $this->parentId;
        }

        $finalChannelId = null;

        if ($this->isSharingUpdate && blank($this->parentId)) {
            $finalChannelId = $this->resolveChannelId($user, $createChannel);

            if ($finalChannelId === false) {
                return;
            }
        }

        if ($finalChannelId !== null) {
            $validated['channel_id'] = $finalChannelId;
        }

        /** @var array<int, array<string, mixed>> $payloads */
        $payloads = [
            [
                ...$validated,
                'to_id' => $this->toId,
                'poll_expires_at' => $this->isPoll ? now()->addDays($this->pollDuration) : null,
            ],
        ];

        foreach ($threadPosts as $index => $postContent) {
            $pollExpiresAt = null;

            if ($this->threadPolls[$index]['isPoll'] ?? false) {
                $pollExpiresAt = now()->addDays((int) $this->threadPolls[$index]['duration']);
            }

            $payloads[] = [
                'to_id' => $this->toId,
                'content' => '__UPDATE__',
                'answer' => $postContent,
                'answer_created_at' => now(),
                'poll_expires_at' => $pollExpiresAt,
            ];
        }

        /** @var list<string> $pollOptions */
        $pollOptions = $this->isPoll ? array_values($validOptions) : [];

        /** @var array<int, array<int, string>> $normalizedThreadPollOptions */
        $normalizedThreadPollOptions = [];
        foreach ($threadPollOptions as $index => $options) {
            $normalizedThreadPollOptions[$index] = $options ?? [];
        }

        $questions = $createQuestion->handle(
            $user,
            $payloads,
            $pollOptions,
            $normalizedThreadPollOptions,
            $finalChannelId,
        );

        $question = $questions[0];

        if ($finalChannelId !== null) {
            $channel = Channel::find($finalChannelId);
            if ($channel instanceof Channel) {
                $this->dispatch('channel-count-updated', channelId: $finalChannelId, count: $channel->questions_count);
            }
        }

        $this->transferImagesFromSourceDraft();
        $this->deleteUnusedImages($imageProcessor);

        $this->reset(['content', 'isPoll', 'pollDuration', 'threadPosts', 'threadPolls', 'imageSourceDraftKey', 'channelName']);
        $this->channelId = $this->initialChannelId;
        unset($this->selectedChannel);
        $this->pollOptions = ['', ''];

        $this->anonymously = $user->prefers_anonymous_questions;

        $this->dispatch('question.created');
        $this->dispatch('close-modal', 'post-create');

        $message = $question->requires_approval
            ? __('Your post is waiting for admin approval.')
            : match (true) {
                $threadPosts->isNotEmpty() => 'Thread sent.',
                filled($this->parentId) => 'Comment sent.',
                $this->isSharingUpdate => 'Update sent.',
                default => 'Question sent.'
            };

        if ($this->isSharingUpdate && ! $question->requires_approval) {
            $this->dispatch('notification.created', message: $message, url: route('questions.show', [
                'username' => $question->to->username,
                'question' => $question,
            ]), actionText: 'View update');
        } else {
            $this->dispatch('notification.created', message: $message);
        }

        if (filled($this->parentId)) {
            $this->js(<<<'JS'
                Livewire.navigate(window.location.href);
            JS);
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        if (Auth::check() && (Auth::user()->isBlocking($this->toId) || Auth::user()->isBlockedBy($this->toId))) {
            return view('livewire.empty');
        }

        $user = new User;

        if (filled($this->toId)) {
            $user = $user->findOrFail($this->toId);
        }

        if (! $this->isSharingUpdate && blank($this->parentId) && filled($this->toId) && Gate::denies('askQuestion', $user)) {
            return view('livewire.questions.unavailable', [
                'message' => $user->question_preference === UserQuestionPreference::NoOne
                    ? __("This user isn't accepting questions right now.")
                    : __("This user isn't accepting questions from you right now."),
            ]);
        }

        return view('livewire.questions.create', [
            'user' => $user,
        ]);
    }

    /**
     * Validate and delete the image if it meets criteria.
     */
    public function deleteImageAfterValidation(string $path, ImageProcessor $imageProcessor): void
    {
        if (! $this->validateImagePath($path, $imageProcessor)) {
            return;
        }

        $this->deleteImage($path, $imageProcessor);
    }

    /**
     * Delete images handed off from another composer when its draft is discarded.
     */
    public function discardSourceImages(ImageProcessor $imageProcessor): void
    {
        if ($this->imageSourceDraftKey === null || $this->imageSourceDraftKey === $this->draftKey()) {
            return;
        }

        $sourceSessionKey = 'images.'.$this->imageSourceDraftKey;
        $sourceImages = session()->get($sourceSessionKey, []);

        if (is_array($sourceImages)) {
            collect($sourceImages)
                ->filter(fn (mixed $path): bool => is_string($path) && Str::startsWith($path, 'images/'))
                ->each(fn (string $path): bool => $imageProcessor->delete($path));
        }

        session()->forget($sourceSessionKey);
        $this->reset('imageSourceDraftKey');
    }

    /**
     * Get the user-facing name for the current composer item.
     */
    private function publishableItem(): string
    {
        return $this->isSharingUpdate() || filled($this->parentId) ? 'posts' : 'questions';
    }

    /**
     * Return the default poll state for an additional thread post.
     *
     * @return array{isPoll: bool, options: array<int, string>, duration: int}
     */
    private function emptyThreadPoll(): array
    {
        return ['isPoll' => false, 'options' => ['', ''], 'duration' => 1];
    }

    /**
     * Validate a poll belonging to a specific composer row.
     *
     * @param  array<string, mixed>  $poll
     * @return array<int, string>|null
     */
    private function validatedPollOptions(array $poll, string $attribute): ?array
    {
        if (! ($poll['isPoll'] ?? false)) {
            return null;
        }

        $durationValue = $poll['duration'] ?? null;
        $duration = is_int($durationValue)
            ? $durationValue
            : (is_numeric($durationValue) ? (int) $durationValue : 0);
        if ($duration < 1 || $duration > 7) {
            $this->addError("{$attribute}.duration", 'Poll duration must be between 1 and 7 days.');

            return null;
        }

        $options = array_values(array_map(
            static fn (mixed $option): string => is_string($option) ? $option : '',
            is_array($poll['options'] ?? null) ? $poll['options'] : [],
        ));

        if (count($options) < 2 || count($options) > 4 || in_array('', array_map(mb_trim(...), $options), true)) {
            $this->addError("{$attribute}.options", 'Polls must have 2 to 4 non-empty options.');

            return null;
        }

        foreach ($options as $option) {
            if (mb_strlen($option) > 40) {
                $this->addError("{$attribute}.options", 'Poll options cannot exceed 40 characters.');

                return null;
            }
        }

        return $options;
    }

    /**
     * Validate if the image path is eligible for deletion.
     */
    private function validateImagePath(string $path, ImageProcessor $imageProcessor): bool
    {
        $images = $this->getSessionImages();

        return in_array($path, $images, true) && $imageProcessor->isValid($path);
    }

    /**
     * Handle the image deletes.
     */
    private function deleteImage(string $path, ImageProcessor $imageProcessor): void
    {
        if ($imageProcessor->delete($path)) {
            $this->cleanSession($path);
        }
    }

    /**
     * Handle the image uploads.
     */
    private function uploadImages(ImageProcessor $imageProcessor): void
    {
        $sessionKey = 'images.'.$this->draftKey();

        collect($this->images)->each(function (UploadedFile $image) use ($imageProcessor, $sessionKey): void {

            $path = $imageProcessor->process($image);

            if ($path) {
                session()->push($sessionKey, $path);

                $this->dispatch(
                    'image.uploaded',
                    path: $imageProcessor->url($path),
                    originalName: $image->getClientOriginalName()
                );
            } else { // @codeCoverageIgnoreStart
                $this->addError('images', 'The image could not be uploaded.');
                $this->dispatch('notification.created', message: 'The image could not be uploaded.');
            } // @codeCoverageIgnoreEnd
        });

        $this->reset('images');
    }

    /**
     * Clean the session of the given image path.
     */
    private function cleanSession(string $path): void
    {
        $sessionKey = 'images.'.$this->draftKey();

        $remainingImages = collect($this->getSessionImages())
            ->reject(fn (string $imagePath): bool => $imagePath === $path);

        session()->put($sessionKey, $remainingImages->toArray());
    }

    /**
     * Get the validation rules for storing.
     *
     * @return array<string, mixed>
     */
    private function validationRules(): array
    {
        $rules = [
            'anonymously' => ['boolean', Rule::excludeIf($this->isSharingUpdate)],
            'content' => ['required', 'string', 'min:1', 'max:'.$this->maxContentLength, new NoBlankCharacters],
        ];

        if ($this->canThread) {
            $rules['threadPosts'] = ['array', 'max:'.(self::MAX_THREAD_POSTS - 1)];
            $rules['threadPosts.*'] = [
                'nullable',
                'string',
                'min:1',
                'max:'.$this->maxContentLength,
                new NoBlankCharacters,
            ];
        }

        return $rules;
    }

    /**
     * Delete any unused images.
     */
    private function deleteUnusedImages(ImageProcessor $imageProcessor): void
    {
        $publishedContent = implode("\n", [$this->content, ...$this->threadPosts]);

        collect($this->getSessionImages())
            ->reject(fn (string $path): bool => str_contains($publishedContent, $path))
            ->each(function (string $path) use ($imageProcessor): void {
                $this->deleteImage($path, $imageProcessor);
            });

        session()->forget('images.'.$this->draftKey());
    }

    /**
     * Move images handed off by another composer into this draft's session.
     */
    private function transferImagesFromSourceDraft(): void
    {
        if ($this->imageSourceDraftKey === null || $this->imageSourceDraftKey === $this->draftKey()) {
            return;
        }

        $sourceSessionKey = 'images.'.$this->imageSourceDraftKey;
        $sourceImages = session()->get($sourceSessionKey, []);

        if (! is_array($sourceImages) || $sourceImages === []) {
            return;
        }

        /** @var array<int, mixed> $sourceImages */
        session()->put('images.'.$this->draftKey(), collect($this->getSessionImages())
            ->merge($sourceImages)
            ->filter(fn (mixed $path): bool => is_string($path))
            ->unique()
            ->values()
            ->all());
        session()->forget($sourceSessionKey);
    }

    /**
     * Get the session images.
     *
     * @return array<int, string>
     */
    private function getSessionImages(): array
    {
        /** @var array<int, string> $images */
        $images = session()->get('images.'.$this->draftKey(), []);

        return $images;
    }
}
