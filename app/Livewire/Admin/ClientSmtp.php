<?php

namespace App\Livewire\Admin;

use App\Models\AdminSmtpCredential;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('SMTP Settings | Eamil')]
class ClientSmtp extends Component
{
    public ?int $credentialId = null;
    public string $smtpHost = 'smtp.gmail.com';
    public string $smtpPort = '587';
    public string $smtpEmail = '';
    public string $smtpPassword = '';
    public string $smtpEncryption = 'tls';
    public string $imapHost = 'imap.gmail.com';
    public string $imapPort = '993';
    public string $imapEncryption = 'ssl';
    public string $imapEmail = '';
    public string $imapPassword = '';
    public string $imapFolder = 'INBOX';

    public function mount(): void
    {
        $this->loadCredential();
    }

    public function saveSmtpCredential(): void
    {
        $this->validate([
            'smtpHost' => ['required', 'string', 'max:190'],
            'smtpPort' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtpEmail' => ['required', 'email', 'max:190'],
            'smtpPassword' => ['nullable', 'string', 'max:500'],
            'smtpEncryption' => ['required', 'in:tls,ssl'],
            'imapHost' => ['required', 'string', 'max:190'],
            'imapPort' => ['required', 'integer', 'min:1', 'max:65535'],
            'imapEncryption' => ['required', 'in:ssl,tls,none'],
            'imapEmail' => ['required', 'email', 'max:190'],
            'imapPassword' => ['nullable', 'string', 'max:500'],
            'imapFolder' => ['required', 'string', 'max:190'],
        ]);

        $existing = $this->credential();
        $data = [
            'client_id' => null,
            'label' => 'Primary SMTP',
            'host' => trim($this->smtpHost),
            'port' => (int) $this->smtpPort,
            'username' => $this->smtpEmail,
            'encryption' => $this->smtpEncryption,
            'from_address' => $this->smtpEmail,
            'from_name' => 'Eamil SMTP',
            'sort_order' => 1,
            'imap_enabled' => true,
            'imap_host' => trim($this->imapHost),
            'imap_port' => (int) $this->imapPort,
            'imap_encryption' => $this->imapEncryption,
            'imap_username' => $this->imapEmail,
            'imap_folder' => $this->imapFolder ?: 'INBOX',
        ];

        if ($this->smtpPassword !== '') {
            $data['password'] = $this->smtpPassword;
        }

        if ($this->imapPassword !== '') {
            $data['imap_password'] = $this->imapPassword;
        }

        if ($existing) {
            if ($this->smtpPassword === '') {
                unset($data['password']);
            }

            if ($this->imapPassword === '') {
                unset($data['imap_password']);
            }

            $existing->update($data);
            $credential = $existing;
            session()->flash('success', 'SMTP configuration updated.');
        } else {
            if ($this->smtpPassword === '') {
                $this->addError('smtpPassword', 'Password is required for new SMTP configuration.');

                return;
            }

            if ($this->imapPassword === '') {
                $this->addError('imapPassword', 'IMAP password is required for new SMTP configuration.');

                return;
            }

            $credential = AdminSmtpCredential::create($data);
            session()->flash('success', 'SMTP configuration saved.');
        }

        $this->credentialId = $credential->id;
    }

    protected function loadCredential(): void
    {
        $credential = $this->credential();

        if (! $credential) {
            return;
        }

        $this->credentialId = $credential->id;
        $this->smtpHost = (string) $credential->host;
        $this->smtpPort = (string) $credential->port;
        $this->smtpEmail = (string) ($credential->username ?: $credential->from_address);
        $this->smtpEncryption = (string) ($credential->encryption ?: 'tls');
        $this->smtpPassword = '';
        $this->imapHost = (string) ($credential->imap_host ?: 'imap.gmail.com');
        $this->imapPort = (string) ($credential->imap_port ?: 993);
        $this->imapEncryption = (string) ($credential->imap_encryption ?: 'ssl');
        $this->imapEmail = (string) ($credential->imap_username ?: $this->smtpEmail);
        $this->imapFolder = (string) ($credential->imap_folder ?: 'INBOX');
        $this->imapPassword = '';
    }

    protected function credential(): ?AdminSmtpCredential
    {
        return AdminSmtpCredential::query()
            ->global()
            ->orderByDesc('sort_order')
            ->orderByDesc('id')
            ->first();
    }

    public function render()
    {
        return view('livewire.admin.client-smtp', [
            'smtpCredential' => $this->credential(),
        ]);
    }
}
