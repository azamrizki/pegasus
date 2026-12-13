<?php

use App\Casts\SanitizedHtml;
use Illuminate\Database\Eloquent\Model;

/**
 * A model with one rich text attribute cast by SanitizedHtml; it never touches the database.
 */
function sanitizedHtmlModel(): Model
{
    return new class extends Model
    {
        /**
         * The casts of the test model.
         *
         * @return array<string, string>
         */
        protected function casts(): array
        {
            return ['body' => SanitizedHtml::class];
        }
    };
}

it('sanitizes the html when the attribute is set', function () {
    $model = sanitizedHtmlModel();
    $model->setAttribute('body', '<p onclick="alert(1)">Hi <a href="javascript:alert(1)">x</a><script>alert(1)</script></p>');

    expect($model->getAttributes()['body'])->toBe('<p>Hi <a rel="noopener noreferrer">x</a></p>')
        ->and($model->getAttribute('body'))->toBe('<p>Hi <a rel="noopener noreferrer">x</a></p>');
});

it('keeps an allowed link and forces rel', function () {
    $model = sanitizedHtmlModel();
    $model->setAttribute('body', '<p><a href="https://example.com" target="_blank">x</a></p>');

    expect($model->getAttribute('body'))->toBe('<p><a href="https://example.com" rel="noopener noreferrer">x</a></p>');
});

it('stores null as null and an empty document as an empty string', function () {
    $model = sanitizedHtmlModel();

    $model->setAttribute('body', null);
    expect($model->getAttributes()['body'])->toBeNull();

    $model->setAttribute('body', '<p></p>');
    expect($model->getAttributes()['body'])->toBe('');
});
