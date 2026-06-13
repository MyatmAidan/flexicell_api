<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class CreateRepository extends Command
{
    protected $signature = 'make:repository {name} {methods? : CRUD letters: a=getAll, c=create, r=findById, u=update, d=delete. E.g. cruda, cr, a}';

    protected $description = 'Create a new repository class and interface (optionally with CRUD: pass methods as second arg, e.g. cruda, cr, a)';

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
     * Derive model name from repository base name (e.g. DiscountRepository -> Discount).
     */
    protected function getModelName(string $repositoryBaseName): string
    {
        return preg_replace('/Repository$/i', '', $repositoryBaseName) ?: $repositoryBaseName;
    }

    public function handle(): int
    {
        $name = $this->argument('name');
        $baseName = class_basename($name);
        $methods = $this->parseMethods($this->argument('methods'));

        $namePath = str_replace('/', DIRECTORY_SEPARATOR, $name);
        $repositoryPath = app_path("Repositories/{$namePath}.php");
        $interfacePath = app_path("Repositories/{$namePath}Interface.php");

        if ($this->files->exists($repositoryPath)) {
            $this->error("Repository {$name} already exists!");

            return Command::FAILURE;
        }

        if ($this->files->exists($interfacePath)) {
            $this->error("Repository Interface {$name}Interface already exists!");

            return Command::FAILURE;
        }

        $directory = dirname($repositoryPath);
        if (!$this->files->isDirectory($directory)) {
            $this->files->makeDirectory($directory, 0755, true);
        }

        $normalizedName = str_replace(['/', '\\'], '\\', $name);
        $parts = array_filter(explode('\\', $normalizedName));
        $namespaceParts = array_slice($parts, 0, -1);
        $namespace = empty($namespaceParts)
            ? 'App\Repositories'
            : 'App\Repositories\\' . implode('\\', $namespaceParts);

        $modelName = $this->getModelName($baseName);
        $modelClass = "App\Models\\{$modelName}";

        $interfaceMethods = $this->buildRepositoryInterfaceMethods($methods, $modelName);
        $repositoryMethods = $this->buildRepositoryMethods($methods, $baseName, $modelName, $modelClass, $namespace);

        $repositoryTemplate = $this->buildRepositoryClass($namespace, $baseName, $modelClass, $repositoryMethods);
        $interfaceTemplate = $this->buildRepositoryInterface($namespace, $baseName, $modelClass, $interfaceMethods);

        $this->files->put($repositoryPath, $repositoryTemplate);
        $this->files->put($interfacePath, $interfaceTemplate);

        $this->info("Repository {$name} and {$name}Interface created successfully.");

        return Command::SUCCESS;
    }

    /**
     * @param  array<int, string>  $methods  ['a','c','r','u','d']
     * @return array<string>
     */
    protected function buildRepositoryInterfaceMethods(array $methods, string $modelShortName): array
    {
        $lines = [];
        if (in_array('a', $methods, true)) {
            $lines[] = 'public function getAll(Request $request);';
        }
        if (in_array('r', $methods, true)) {
            $lines[] = 'public function findById($id): ?' . $modelShortName . ';';
        }
        if (in_array('c', $methods, true)) {
            $lines[] = 'public function create($data): ' . $modelShortName . ';';
        }
        if (in_array('u', $methods, true)) {
            $lines[] = 'public function update($id, $data): ' . $modelShortName . ';';
        }
        if (in_array('d', $methods, true)) {
            $lines[] = 'public function delete($id): ' . $modelShortName . ';';
        }

        return $lines;
    }

    /**
     * @param  array<int, string>  $methods
     */
    protected function buildRepositoryMethods(array $methods, string $baseName, string $modelName, string $modelClass, string $namespace): string
    {
        if (empty($methods)) {
            return '';
        }

        $varName = lcfirst($modelName);
        $body = [];
        if (in_array('a', $methods, true)) {
            $body[] = <<<PHP
    public function getAll(Request \$request)
    {
        \$query = {$modelName}::query();
        \$query = Utility::applySearch(\$request, \$query, ['name']);
        \$query = Utility::applySort(\$request, \$query, ['name', 'created_at'], 'created_at');
        \$query = Utility::applyFilter(\$request, \$query, ['organization_id']);
        return Utility::applyPagination(\$request, \$query, 15);
    }
PHP;
        }
        if (in_array('r', $methods, true)) {
            $body[] = <<<PHP
    public function findById(\$id): ?{$modelName}
    {
        return {$modelName}::find(\$id);
    }
PHP;
        }
        if (in_array('c', $methods, true)) {
            $body[] = <<<PHP
    public function create(\$data): {$modelName}
    {
        return {$modelName}::create(\$data);
    }
PHP;
        }
        if (in_array('u', $methods, true)) {
            $body[] = <<<PHP
    public function update(\$id, \$data): {$modelName}
    {
        \${$varName} = {$modelName}::findOrFail(\$id);
        \${$varName}->update(\$data);

        return \${$varName};
    }
PHP;
        }
        if (in_array('d', $methods, true)) {
            $body[] = <<<PHP
    public function delete(\$id): {$modelName}
    {
        \${$varName} = {$modelName}::findOrFail(\$id);
        \${$varName}->delete();

        return \${$varName};
    }
PHP;
        }

        return implode("\n\n", $body);
    }

    protected function buildRepositoryClass(string $namespace, string $baseName, string $modelClass, string $methods): string
    {
        $methodKeys = $this->parseMethods($this->argument('methods'));
        $useRequest = in_array('a', $methodKeys, true);
        $useLines = [];
        if ($methods !== '') {
            $useLines[] = "use {$modelClass};";
        }
        if ($useRequest) {
            $useLines[] = 'use App\Utility;';
            $useLines[] = 'use Illuminate\Http\Request;';
        }
        $useBlock = implode("\n", $useLines);
        if ($useBlock !== '') {
            $useBlock .= "\n";
        }

        $methodsBlock = $methods !== '' ? "\n" . $methods . "\n" : '';

        return <<<EOT
<?php

declare(strict_types=1);

namespace {$namespace};

{$useBlock}
class {$baseName} implements {$baseName}Interface
{
    public function __construct()
    {
        //
    }
{$methodsBlock}
}
EOT;
    }

    protected function buildRepositoryInterface(string $namespace, string $baseName, string $modelClass, array $interfaceMethods): string
    {
        $useLines = [];
        if (! empty($interfaceMethods)) {
            $useLines[] = "use {$modelClass};";
            if (str_contains(implode('', $interfaceMethods), 'getAll')) {
                array_unshift($useLines, 'use Illuminate\Http\Request;');
            }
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
