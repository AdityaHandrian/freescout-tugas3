<?php

namespace App\Providers;

use App\Fp\Sla\SlaService;
use App\Fp\Triage\ConversationTag;
use App\Fp\Triage\TriageService;
use Illuminate\Support\ServiceProvider;

/**
 * FP EPL Kelompok 8.
 *
 * Plugs the new features into FreeScout through its hooks (Eventy) only:
 * the core views and FetchEmails are not edited.
 *
 * - stylesheets                          modern theme (public/css/fp-theme.css)
 * - menu.append / menu.selected          "Insights" menu item
 * - conversations_table.preload_table_data   tags of the listed conversations (one query)
 * - conversations_table.before_subject   SLA badge and tags in the list
 * - conversation.after_subject           triage and SLA panel in the conversation
 */
class FpServiceProvider extends ServiceProvider
{
    /** @var array Tags of conversations listed on the current page. */
    protected static $list_tags = [];

    public function register()
    {
        $this->app->singleton(SlaService::class);
        $this->app->singleton(TriageService::class);
    }

    public function boot()
    {
        $this->loadViewsFrom(resource_path('views/fp'), 'fp');

        \Eventy::addFilter('stylesheets', function ($styles) {
            $styles[] = '/css/fp-theme.css';

            return $styles;
        }, 30);

        \Eventy::addFilter('menu.selected', function ($menu) {
            $menu['insights'] = 'insights';

            return $menu;
        });

        \Eventy::addAction('menu.append', function () {
            echo view('fp::partials/menu_item')->render();
        });

        \Eventy::addFilter('conversations_table.preload_table_data', function ($conversations) {
            self::$list_tags = ConversationTag::namesByConversation($conversations->pluck('id')->toArray());

            return $conversations;
        });

        \Eventy::addAction('conversations_table.before_subject', function ($conversation) {
            echo view('fp::partials/list_badges', [
                'sla'  => app(SlaService::class)->getStatus($conversation),
                'tags' => self::$list_tags[$conversation->id] ?? [],
            ])->render();
        });

        \Eventy::addAction('conversation.after_subject', function ($conversation, $mailbox = null) {
            echo view('fp::partials/conversation_panel', [
                'conversation' => $conversation,
                'sla'          => app(SlaService::class)->getStatus($conversation),
                'triage'       => TriageService::getExplanation($conversation),
                'tags'         => ConversationTag::where('conversation_id', $conversation->id)->orderBy('name')->pluck('name')->toArray(),
            ])->render();
        }, 20, 2);
    }
}
