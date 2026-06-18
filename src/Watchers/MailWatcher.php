<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Mail\Events\MessageSent;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class MailWatcher extends Watcher
{
    public function type(): EntryType
    {
        return EntryType::Mail;
    }

    public function register(Application $app): void
    {
        $app['events']->listen(MessageSent::class, function (MessageSent $event): void {
            $this->record($event->message, $event->data['mailer'] ?? null);
        });
    }

    private function record(Email $message, ?string $mailer): void
    {
        Watch::record(IncomingEntry::make(EntryType::Mail, [
            'mailer'  => $mailer,
            'subject' => $message->getSubject(),
            'from'    => $this->addresses($message->getFrom()),
            'to'      => $this->addresses($message->getTo()),
            'cc'      => $this->addresses($message->getCc()),
            'bcc'     => $this->addresses($message->getBcc()),
            'html'    => $this->trim($message->getHtmlBody() !== null ? (string) $message->getHtmlBody() : null, 8000),
        ]));
    }

    /**
     * @param  array<int, Address>  $addresses
     * @return array<int, string>
     */
    private function addresses(array $addresses): array
    {
        return array_map(
            static fn (Address $address): string => trim($address->getName().' <'.$address->getAddress().'>'),
            $addresses,
        );
    }
}
