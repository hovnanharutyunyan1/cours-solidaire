<?php

namespace App\Command;

use App\Repository\CourseSolidaireRepository;
use App\Service\AttributionDossard;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:attribuer-dossards-manquants',
    description: 'Attribue un dossard aux participations validées qui n’en ont pas encore.',
)]
class AttribuerDossardsManquantsCommand extends Command
{
    public function __construct(
        private readonly CourseSolidaireRepository $courseRepository,
        private readonly AttributionDossard $attributionDossard,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('course', InputArgument::REQUIRED, 'Identifiant de la course');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $courseId = (int) $input->getArgument('course');
        $course = $this->courseRepository->find($courseId);

        if (null === $course) {
            $io->error(\sprintf('Aucune course trouvée avec l’identifiant %d.', $courseId));

            return Command::FAILURE;
        }

        $nombre = $this->attributionDossard->attribuerDossardsManquants($course);

        $io->success(\sprintf(
            '%d dossard(s) attribué(s) pour la course « %s ».',
            $nombre,
            (string) $course->getLieu(),
        ));

        return Command::SUCCESS;
    }
}
