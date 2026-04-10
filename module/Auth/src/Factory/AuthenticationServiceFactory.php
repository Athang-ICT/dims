<?php
namespace Auth\Factory;

use Interop\Container\ContainerInterface;
use Laminas\Authentication\AuthenticationService;
use Laminas\Authentication\AuthenticationService;
use Laminas\Authentication\Adapter\AdapterInterface;
use Laminas\Authentication\Result;
use Laminas\ServiceManager\Factory\FactoryInterface;

class AuthenticationServiceFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Laminas\Db\Adapter\Adapter');
        // Custom adapter to support email or mobile and password_verify
        $authAdapter = new class($dbAdapter) implements AdapterInterface {
            private $dbAdapter;
            private $identity;
            private $credential;
            public function __construct($dbAdapter) {
                $this->dbAdapter = $dbAdapter;
            }
            public function setIdentity($identity) {
                $this->identity = $identity;
            }
            public function setCredential($credential) {
                $this->credential = $credential;
            }
            public function authenticate() {
                $sql = 'SELECT * FROM sys_users WHERE email = ? OR mobile = ? LIMIT 1';
                $statement = $this->dbAdapter->createStatement($sql, [$this->identity, $this->identity]);
                $result = $statement->execute();
                if ($row = $result->current()) {
                    if (password_verify($this->credential, $row['password'])) {
                        return new Result(Result::SUCCESS, $row, ['Authentication successful']);
                    }
                    return new Result(Result::FAILURE_CREDENTIAL_INVALID, null, ['Invalid password']);
                }
                return new Result(Result::FAILURE_IDENTITY_NOT_FOUND, null, ['User not found']);
            }
        };
        return new AuthenticationService(null, $authAdapter);
    }
}

