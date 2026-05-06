<?php declare(strict_types=1);

namespace Anticipater\AiMaintenance\Command;

use Anticipater\AiMaintenance\Service\WorkspaceSyncService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'anticipater:workspace:sync',
    description: 'Erstellt ein anonymisiertes Shopware Backup und sendet Projektdateien ohne Media an den Anticipater KI Workspace.'
)]
class SyncWorkspaceCommand extends Command
{
    public function __construct(private readonly WorkspaceSyncService $workspaceSyncService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('endpoint', null, InputOption::VALUE_REQUIRED, 'Anticipater Workspace Upload Endpoint')
            ->addOption('token', null, InputOption::VALUE_REQUIRED, 'Bearer Token für den Workspace Upload');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $endpoint = (string) ($input->getOption('endpoint') ?: getenv('ANTICIPATER_AI_ENDPOINT'));
        $token = (string) ($input->getOption('token') ?: getenv('ANTICIPATER_AI_TOKEN'));

        if ($endpoint === '' || $token === '') {
            $io->error('ANTICIPATER_AI_ENDPOINT und ANTICIPATER_AI_TOKEN müssen gesetzt sein.');

            return Command::INVALID;
        }

        $io->section('Anticipater Shopware Workspace Sync');
        $io->writeln('Erstelle anonymisiertes Datenbank-Backup.');
        $io->writeln('Packe Projektdateien ohne Media, Cache, Vendor, Secrets und lokale Laufzeitdaten.');

        $result = $this->workspaceSyncService->sync($endpoint, $token);

        $io->success(sprintf('Workspace Sync "%s" wurde übertragen.', $result['syncId']));
        $io->writeln(sprintf('DB Backup: %s', $result['databaseBackupPath']));
        $io->writeln(sprintf('Projektarchiv: %s', $result['projectArchivePath']));

        if (is_array($result['workspaceResponse']) && isset($result['workspaceResponse']['testserverUrl'])) {
            $io->writeln(sprintf('Lokaler Testserver: %s', $result['workspaceResponse']['testserverUrl']));
        }

        return Command::SUCCESS;
    }
}
