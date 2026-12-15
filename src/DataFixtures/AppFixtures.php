<?php

namespace App\DataFixtures;

use App\Entity\Availability;
use App\Entity\Badge;
use App\Entity\Booking;
use App\Entity\LearningPath;
use App\Entity\Offer;
use App\Entity\Review;
use App\Entity\Session;
use App\Entity\Skill;
use App\Entity\Transaction;
use App\Entity\User;
use App\Entity\Wallet;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher) {}

    public function load(ObjectManager $manager): void
    {
        // 1. Comptes de démo (Groupe 4 + Admin/Staff)
        $usersData = [
            ['admin@skillswap.tn', 'Admin SkillSwap', ['ROLE_ADMIN'], 'avance', 10],
            ['staff@skillswap.tn', 'Staff Modération', ['ROLE_STAFF'], 'avance', 5],
            ['malak@skillswap.tn', 'Ifaoui Malak', ['ROLE_USER'], 'avance', 6],
            ['imene@skillswap.tn', 'Imene Chaibi', ['ROLE_USER'], 'intermediaire', 5],
            ['rayen@skillswap.tn', 'Med Rayen Chaabi', ['ROLE_USER'], 'intermediaire', 4],
            ['seif@skillswap.tn', 'Seif Badrouchi', ['ROLE_USER'], 'avance', 5],
        ];

        $users = [];
        foreach ($usersData as [$email, $name, $roles, $level, $credits]) {
            $u = (new User())
                ->setEmail($email)
                ->setFullName($name)
                ->setRoles($roles)
                ->setLevel($level)
                ->setLanguage('Français')
                ->setIsVerified(true)
                ->setBio('Membre actif de la communauté SkillSwap Campus.');
            $u->setPassword($this->passwordHasher->hashPassword($u, 'SkillSwap@2026'));

            $wallet = (new Wallet())->setOwner($u)->setTimeCredits($credits)->setBalanceEur('100.00');
            $u->setWallet($wallet);

            $manager->persist($u);
            $manager->persist($wallet);
            $users[$email] = $u;
        }

        // 2. Compétences
        $skillsData = [
            ['Symfony 7', 'Développement Web', 'Framework PHP moderne, Doctrine ORM, Security et Twig.'],
            ['Cybersécurité', 'Sécurité & Réseaux', 'OWASP Top 10, audit applicatif et bonnes pratiques.'],
            ['Python & Data', 'Data Science', 'Scripting, automatisation et analyse de données.'],
            ['UI/UX Design', 'Design', 'Maquettage Figma, Bootstrap 5 et accessibilité.'],
        ];
        $skills = [];
        foreach ($skillsData as [$name, $cat, $desc]) {
            $s = (new Skill())->setName($name)->setCategory($cat)->setDescription($desc);
            $manager->persist($s);
            $skills[$name] = $s;
        }

        // 3. Offres + Créneaux
        $offersData = [
            ['Atelier Symfony 7 pour débutants', 'Symfony 7', 'malak@skillswap.tn', 'debutant', 1, '15.00', 4.9],
            ['Sécuriser son app Symfony (Voters & CSRF)', 'Cybersécurité', 'malak@skillswap.tn', 'intermediaire', 2, '25.00', 5.0],
            ['Créer un catalogue filtrable avec Doctrine', 'Symfony 7', 'imene@skillswap.tn', 'intermediaire', 1, '18.00', 4.7],
            ['Python pour l\'automatisation réseau', 'Python & Data', 'rayen@skillswap.tn', 'debutant', 1, '15.00', 4.6],
            ['Dashboard responsive Bootstrap 5 & Chart.js', 'UI/UX Design', 'seif@skillswap.tn', 'avance', 2, '22.00', 4.8],
        ];
        $offers = [];
        foreach ($offersData as $idx => [$title, $skillName, $mentorEmail, $level, $credits, $eur, $rating]) {
            $o = (new Offer())
                ->setTitle($title)
                ->setDescription('Session pratique de mentorat en direct avec exercices guidés et support PDF.')
                ->setSkill($skills[$skillName])
                ->setMentor($users[$mentorEmail])
                ->setLevel($level)
                ->setLanguage('Français')
                ->setPriceCredits($credits)
                ->setPriceEur($eur)
                ->setDurationMinutes(60 * $credits)
                ->setStatus(Offer::STATUS_APPROVED)
                ->setAverageRating($rating);
            $manager->persist($o);
            $offers[] = $o;

            // 3 créneaux libres par offre
            for ($d = 1; $d <= 3; $d++) {
                $start = (new \DateTimeImmutable(sprintf('+%d days', $d + $idx)))->setTime(14 + $d, 0);
                $slot = (new Availability())
                    ->setOffer($o)
                    ->setStartAt($start)
                    ->setEndAt($start->modify('+1 hour'))
                    ->setIsBooked(false);
                $manager->persist($slot);
            }
        }

        // 4. Parcours objectif
        $path = (new LearningPath())
            ->setTitle('Devenir Développeur Symfony 7 Full-Stack')
            ->setDescription('Parcours progressif de 3 ateliers pour maîtriser Symfony 7, Doctrine et la sécurité.')
            ->setTargetLevel('intermediaire')
            ->setEstimatedHours(4)
            ->setRoadmapSteps([
                'Étape 1 : Initialiser son projet Symfony 7 et Doctrine ORM',
                'Étape 2 : Construire un catalogue filtrable et paginé',
                'Étape 3 : Sécuriser les routes avec Security & Voters',
            ])
            ->addOffer($offers[0])
            ->addOffer($offers[2])
            ->addOffer($offers[1]);
        $manager->persist($path);

        // 5. Badges
        $b1 = (new Badge())->setName('Premier Mentorat')->setCode('FIRST_SESSION')->setIcon('🎓')->setDescription('A complété sa première session')->setThreshold(1);
        $b2 = (new Badge())->setName('Super Mentor')->setCode('SUPER_MENTOR')->setIcon('🏆')->setDescription('A enseigné 5 heures de mentorat')->setCriteriaType('mentor_hours')->setThreshold(5);
        $b1->addUser($users['malak@skillswap.tn']);
        $b2->addUser($users['malak@skillswap.tn']);
        $manager->persist($b1);
        $manager->persist($b2);

        // 6. Exemple de réservation terminée + avis
        $bookedSlot = (new Availability())
            ->setOffer($offers[0])
            ->setStartAt(new \DateTimeImmutable('-2 days'))
            ->setEndAt(new \DateTimeImmutable('-2 days +1 hour'))
            ->setIsBooked(true);
        $manager->persist($bookedSlot);

        $booking = (new Booking())
            ->setStudent($users['imene@skillswap.tn'])
            ->setOffer($offers[0])
            ->setAvailability($bookedSlot)
            ->setPaymentMethod(Booking::PAYMENT_SIMULATED)
            ->setTotalCredits(0)
            ->setTotalEur('15.00')
            ->setStatus(Booking::STATUS_TERMINE)
            ->logTransition('brouillon', 'confirme', 'imene@skillswap.tn')
            ->logTransition('confirme', 'termine', 'malak@skillswap.tn');
        $session = (new Session())->setBooking($booking)->setMentorCredited(true)->setCompletedAt(new \DateTimeImmutable('-1 day'));
        $booking->setSession($session);
        $manager->persist($booking);
        $manager->persist($session);

        $review = (new Review())
            ->setAuthor($users['imene@skillswap.tn'])
            ->setOffer($offers[0])
            ->setRating(5)
            ->setComment('Excellente séance, explications très claires sur Symfony 7 !');
        $manager->persist($review);

        $tx = (new Transaction())
            ->setWallet($users['malak@skillswap.tn']->getWallet())
            ->setType(Transaction::TYPE_CREDIT_EARNED)
            ->setAmountCredits(1)
            ->setDescription('Séance clôturée : Atelier Symfony 7');
        $manager->persist($tx);

        $manager->flush();
    }
}
