<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// cd d:/ProgramFiles/laragon/www/e-claim-mpm-web && php database/migrations/rename_sql_files.php 

class SQLSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define the path to the "Default data" folder
        $dataPath = database_path('seeders/default_data/*.sql');

        // Get all .sql files in the directory
        $sqlFiles = glob($dataPath);

        // Disable foreign key checks once for all imports
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // Loop through each file and import it
        foreach ($sqlFiles as $sqlFile) {
            $fileName = basename($sqlFile);
            $this->command->info("Importing {$fileName}...");

            // Read file content
            $sqlContent = file_get_contents($sqlFile);

            // Check if file content is empty or contains only whitespace
            if (empty(trim($sqlContent))) {
                $this->command->error("Error: {$fileName} is empty or contains only whitespace");
                continue;
            }

            // Check for BOM (Byte Order Mark) which can cause issues
            if (substr($sqlContent, 0, 3) === "\xEF\xBB\xBF") {
                $sqlContent = substr($sqlContent, 3);
            }

            // Extract only INSERT INTO statements
            preg_match_all('/INSERT INTO\s+`?\w+`?\s+.*?;/is', $sqlContent, $matches);

            if (empty($matches[0])) {
                $this->command->error("No INSERT statements found in {$fileName}");
                continue;
            }

            // Execute each INSERT statement with proper error handling
            try {
                foreach ($matches[0] as $insertStatement) {
                    DB::unprepared($insertStatement);
                }
            } catch (\Exception $e) {
                $this->command->error("Error importing {$fileName}: " . $e->getMessage());
                continue;
            }
            $this->command->info("Successfully imported {$fileName}");
        }

        // Re-enable foreign key checks after all imports are done
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
}
