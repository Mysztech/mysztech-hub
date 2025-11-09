<?php

namespace App\Forms\Components;

use Closure;
use Filament\Forms\Components\Field;
use Illuminate\Support\Facades\Log;

class MessageBanner extends Field
{
    protected string $view = 'forms.components.message-banner';

    protected mixed $content = null;

    protected mixed $style = null;

    public function content(mixed $content): static
    {
        $this->content = $content;
        return $this;
    }

    public function getContent(): mixed
    {
        return $this->evaluate($this->content);
    }

    public function style(mixed $style): static
    {
        $this->style = $style;
        return $this;
    }

    public function getStyle(): mixed
    {
        return $this->evaluate($this->style);
    }
}
