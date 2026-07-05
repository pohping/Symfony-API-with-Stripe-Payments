<?php

// namespace App\Command;

// use App\Repository\UsersRepository;
// use App\Server\NotificationServer;
// use App\Service\JWTProvider;
// // use Ratchet\Http\HttpServer;
// // use Ratchet\Server\IoServer;
// // use Ratchet\WebSocket\WsServer;
// use Symfony\Component\Console\Attribute\AsCommand;
// use Symfony\Component\Console\Command\Command;


// #[
//   AsCommand(
//     name: 'app:notification-server',
//     description: 'Run notification server.'
//   )
// ]
// final class ServerCommand extends Command
// {
//   public function __construct(
//     private JWTProvider $jwtProvider,
//     private UsersRepository $usersRepository
//   ) {
//     parent::__construct();
//   }

//   protected function execute(
//     \Symfony\Component\Console\Input\InputInterface $input,
//     \Symfony\Component\Console\Output\OutputInterface $output
//   ): int {
//     // $server = IoServer::factory(
//     //   new HttpServer(
//     //     new WsServer(
//     //       new NotificationServer(
//     //         $this->jwtProvider,
//     //         $this->usersRepository
//     //       )
//     //     )
//     //   ),
//     //   8080
//     // );

//     // $server->run();

//     return 0;
//   }
// }
