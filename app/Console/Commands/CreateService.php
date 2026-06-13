<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class CreateService extends Command
{
    protected $signature = 'make:service {name} {methods? : CRUD letters: a=getAll, c=create, r=findById, u=update, d=delete. E.g. cruda, cr, a}';

    protected $description = 'Create a new service class and interface (optionally with CRUD: pass methods as second arg, e.g. cruda, cr, a)';

    protected Filesystem $files;

    public function __construct(Filesystem $files)
    {
        parent::__construct();
        $this->files = $files;
    }

    /**
     * Parse methods argument into array of keys: a, c, r, u, d.
     *
     * @return array<int, string>
     */
    protected function parseMethods(?string $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $value = strtolower(trim(ltrim($value, '-')));
        $allowed = ['a', 'c', 'r', 'u', 'd'];
        $result = [];
        foreach (str_split($value) as $char) {
            if (in_array($char, $allowed, true) && ! in_array($char, $result, true)) {
                $result[] = $char;
            }
        }

        return $result;
    }

    /**
     * Derive repository interface name from service base name (e.g. DiscountService -> DiscountRepositoryInterface).
     */
    protected function getRepositoryInterfaceName(string $serviceBaseName): string
    {
        $base = preg_replace('/Service$/i', '', $serviceBaseName);

        return $base ? $base . 'RepositoryInterface' : $serviceBaseName . 'RepositoryInterface';
    }

    /**
     * Derive model name from service base name (e.g. DiscountService -> Discount).
     */
    protected function getModelName(string $serviceBaseName): string
    {
        return preg_replace('/Service$/i', '', $serviceBaseName) ?: $serviceBaseName;
    }

    public function handle(): int
    {
        $name = $this->argument('name');
        $baseName = class_basename($name);
        $methods = $this->parseMethods($this->argument('methods'));

        $namePath = str_replace('/', DIRECTORY_SEPARATOR, $name);
        $servicePath = app_path("Services/{$namePath}.php");
        $interfacePath = app_path("Services/{$namePath}Interface.php");

        if ($this->files->exists($servicePath)) {
            $this->error("Service {$name} already exists!");

            return Command::FAILURE;
        }

        if ($this->files->exists($interfacePath)) {
            $this->error("Service Interface {$name}Interface already exists!");

            return Command::FAILURE;
        }

        $directory = dirname($servicePath);
        if (!$this->files->isDirectory($directory)) {
            $this->files->makeDirectory($directory, 0755, true);
        }

        $normalizedName = str_replace(['/', '\\'], '\\', $name);
        $parts = array_filter(explode('\\', $normalizedName));
        $namespaceParts = array_slice($parts, 0, -1);
        $namespace = empty($namespaceParts)
            ? 'App\Services'
            : 'App\Services\\' . implode('\\', $namespaceParts);

        $repositoryInterfaceName = $this->getRepositoryInterfaceName($baseName);
        $modelName = $this->getModelName($baseName);
        $repositoryNamespaceParts = $namespaceParts;
        $repositoryNamespace = empty($repositoryNamespaceParts)
            ? 'App\Repositories'
            : 'App\Repositories\\' . implode('\\', $repositoryNamespaceParts);
        $repositoryInterfaceFqcn = $repositoryNamespace . '\\' . $repositoryInterfaceName;

        $interfaceMethods = $this->buildServiceInterfaceMethods($methods, $modelName);
        $serviceMethods = $this->buildServiceMethods($methods, $repositoryInterfaceName, $modelName);

        $serviceTemplate = $this->buildServiceClass($namespace, $baseName, $repositoryInterfaceFqcn, $repositoryInterfaceName, $serviceMethods);
        $interfaceTemplate = $this->buildServiceInterface($namespace, $baseName, $modelName, $interfaceMethods);

        $this->files->put($servicePath, $serviceTemplate);
        $this->files->put($interfacePath, $interfaceTemplate);

        $this->info("Service {$name} and {$name}Interface created successfully.");

        return Command::SUCCESS;
    }

    /**
     * @param  array<int, string>  $methods
     * @return array<string>
     */
    protected function buildServiceInterfaceMethods(array $methods, string $modelName): array
    {
        $lines = [];
        if (in_array('a', $methods, true)) {
            $lines[] = 'public function getAll(Request $request);';
        }
        if (in_array('r', $methods, true)) {
            $lines[] = 'public function findById($id): ?' . $modelName . ';';
        }
        if (in_array('c', $methods, true)) {
            $lines[] = 'public function create($data): ' . $modelName . ';';
        }
        if (in_array('u', $methods, true)) {
            $lines[] = 'public function update($id, $data): ' . $modelName . ';';
        }
        if (in_array('d', $methods, true)) {
            $lines[] = 'public function delete($id): ' . $modelName . ';';
        }

        return $lines;
    }

    /**
     * @param  array<int, string>  $methods
     */
    protected function buildServiceMethods(array $methods, string $repositoryInterfaceName, string $modelName): string
    {
        if (empty($methods)) {
            return '';
        }

        $varName = lcfirst($repositoryInterfaceName);
        $varName = str_replace('Interface', '', $varName);
        $varName = lcfirst($varName);

        $body = [];
        if (in_array('a', $methods, true)) {
            $body[] = <<<PHP
    public function getAll(Request \$request)
    {
        return \$this->{$varName}->getAll(\$request);
    }
PHP;
        }
        if (in_array('r', $methods, true)) {
            $body[] = <<<PHP
    public function findById(\$id): ?{$modelName}
    {
        return \$this->{$varName}->findById(\$id);
    }
PHP;
        }
        if (in_array('c', $methods, true)) {
            $body[] = <<<PHP
    public function create(\$data): {$modelName}
    {
        return \$this->{$varName}->create(\$data);
    }
PHP;
        }
        if (in_array('u', $methods, true)) {
            $body[] = <<<PHP
    public function update(\$id, \$data): {$modelName}
    {
        return \$this->{$varName}->update(\$id, \$data);
    }
PHP;
        }
        if (in_array('d', $methods, true)) {
            $body[] = <<<PHP
    public function delete(\$id): {$modelName}
    {
        return \$this->{$varName}->delete(\$id);
    }
PHP;
        }

        return implode("\n\n", $body);
    }

    protected function buildServiceClass(string $namespace, string $baseName, string $repositoryInterfaceFqcn, string $repositoryInterfaceName, string $methods): string
    {
        $modelName = $this->getModelName($baseName);
        $varName = lcfirst(str_replace('Interface', '', $repositoryInterfaceName));
        $methodsBlock = $methods !== '' ? "\n" . $methods . "\n" : '';
        $useRequest = str_contains($methods, 'getAll');
        $useLines = [];
        if ($methods !== '') {
            $useLines[] = "use {$repositoryInterfaceFqcn};";
            $useLines[] = "use App\Models\\{$modelName};";
        }
        if ($useRequest) {
            $useLines[] = 'use Illuminate\Http\Request;';
        }
        $useBlock = implode("\n", array_unique($useLines));
        $constructor = $methods !== ''
            ? "public function __construct(\n        private {$repositoryInterfaceName} \${$varName}\n    ) {}"
            : 'public function __construct() {}';

        return <<<EOT
<?php

declare(strict_types=1);

namespace {$namespace};

{$useBlock}

class {$baseName} implements {$baseName}Interface
{
    {$constructor}
{$methodsBlock}
}
EOT;
    }

    protected function buildServiceInterface(string $namespace, string $baseName, string $modelName, array $interfaceMethods): string
    {
        $hasGetAll = ! empty($interfaceMethods) && str_contains(implode('', $interfaceMethods), 'getAll');
        $useLines = [];
        if ($hasGetAll) {
            $useLines[] = 'use Illuminate\Http\Request;';
        }
        if (! empty($interfaceMethods)) {
            $useLines[] = "use App\Models\\{$modelName};";
        }
        $useBlock = implode("\n", $useLines);
        if ($useBlock !== '') {
            $useBlock .= "\n";
        }
        $methodsBlock = '';
        foreach ($interfaceMethods as $line) {
            $methodsBlock .= "    {$line}\n";
        }
        $methodsBlock = $methodsBlock !== '' ? "\n" . rtrim($methodsBlock) . "\n" : "    //\n";

        return <<<EOT
<?php

declare(strict_types=1);

namespace {$namespace};

{$useBlock}
interface {$baseName}Interface
{
{$methodsBlock}
}
EOT;
    }
}
