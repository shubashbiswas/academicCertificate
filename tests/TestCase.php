<?php
/**
 * Base Test Case for Reviewer Certificate Plugin
 *
 * Provides common functionality and helpers for all test classes.
 */

use PHPUnit\Framework\TestCase as PHPUnitTestCase;

abstract class TestCase extends PHPUnitTestCase
{
    /** @var array Stores created mock objects */
    protected $mocks = [];

    /** @var DatabaseMock Database mock instance */
    protected $dbMock;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Initialize database mock
        $this->dbMock = new DatabaseMock();

        // Clear any previous test data
        $this->clearTestData();
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        $this->clearTestData();
        $this->mocks = [];
        $this->dbMock = null;

        parent::tearDown();
    }

    /**
     * Clear test data and temporary files
     */
    protected function clearTestData(): void
    {
        if (defined('TESTS_DIR')) {
            $tmpDir = TESTS_DIR . '/tmp';
            if (is_dir($tmpDir)) {
                $files = glob($tmpDir . '/*');
                foreach ($files as $file) {
                    if (is_file($file)) {
                        @unlink($file);
                    }
                }
            }
        }
    }

    /**
     * Create a mock OJS User object
     *
     * @param int $userId
     * @param string $firstName
     * @param string $lastName
     * @param string $email
     * @return object
     */
    protected function createMockUser(
        int $userId = 1,
        string $firstName = 'Test',
        string $lastName = 'Reviewer',
        string $email = 'test@example.com'
    ) {
        $user = new class($userId, $firstName, $lastName, $email) {
            private int $id;
            private string $firstName;
            private string $lastName;
            private string $email;

            public function __construct(int $id, string $firstName, string $lastName, string $email) {
                $this->id = $id;
                $this->firstName = $firstName;
                $this->lastName = $lastName;
                $this->email = $email;
            }

            public function getId(): int { return $this->id; }
            public function getFirstName(): string { return $this->firstName; }
            public function getLastName(): string { return $this->lastName; }
            public function getFullName(): string { return $this->firstName . ' ' . $this->lastName; }
            public function getEmail(): string { return $this->email; }
        };

        $this->mocks['user_' . $userId] = $user;
        return $user;
    }

    /**
     * Create a mock OJS Context (Journal) object
     *
     * @param int $contextId
     * @param string $name
     * @param string $acronym
     * @return object
     */
    protected function createMockContext(
        int $contextId = 1,
        string $name = 'Test Journal',
        string $acronym = 'TJ',
        string $path = 'testjournal'
    ) {
        $context = new class($contextId, $name, $acronym, $path) {
            private int $id;
            private string $name;
            private string $acronym;
            private string $path;

            public function __construct(int $id, string $name, string $acronym, string $path) {
                $this->id = $id;
                $this->name = $name;
                $this->acronym = $acronym;
                $this->path = $path;
            }

            public function getId(): int { return $this->id; }
            public function getName(): string { return $this->name; }
            public function getLocalizedName(): string { return $this->name; }
            public function getAcronym(): string { return $this->acronym; }
            public function getPath(): string { return $this->path; }
        };

        $this->mocks['context_' . $contextId] = $context;
        return $context;
    }

    /**
     * Create a mock OJS Submission object
     *
     * @param int $submissionId
     * @param string $title
     * @param int $contextId
     * @return object
     */
    protected function createMockSubmission(
        int $submissionId = 1,
        string $title = 'Test Manuscript',
        int $contextId = 1
    ) {
        $publication = $this->createMockPublication($title);
        $submission = new class($submissionId, $title, $contextId, $publication) {
            private int $id;
            private string $title;
            private int $contextId;
            private object $publication;

            public function __construct(int $id, string $title, int $contextId, object $publication) {
                $this->id = $id;
                $this->title = $title;
                $this->contextId = $contextId;
                $this->publication = $publication;
            }

            public function getId(): int { return $this->id; }
            public function getLocalizedTitle(): string { return $this->title; }
            public function getCurrentPublication(): object { return $this->publication; }
            public function getData(string $key) {
                return $key === 'contextId' ? $this->contextId : null;
            }
        };

        $this->mocks['submission_' . $submissionId] = $submission;
        return $submission;
    }

    /**
     * Create a mock OJS Publication object
     *
     * @param string $title
     * @return object
     */
    protected function createMockPublication(string $title = 'Test Manuscript')
    {
        return new class($title) {
            private string $title;

            public function __construct(string $title) {
                $this->title = $title;
            }

            public function getLocalizedTitle(): string { return $this->title; }
            public function getData(string $key) {
                return $key === 'title' ? $this->title : null;
            }
        };
    }

    /**
     * Create a mock ReviewAssignment object
     *
     * @param int $reviewId
     * @param int $submissionId
     * @param int $reviewerId
     * @param string $dateCompleted
     * @return object
     */
    protected function createMockReviewAssignment(
        int $reviewId = 1,
        int $submissionId = 1,
        int $reviewerId = 1,
        ?string $dateCompleted = null
    ) {
        $completed = $dateCompleted ?: date('Y-m-d H:i:s');
        $review = new class($reviewId, $submissionId, $reviewerId, $completed) {
            private int $id;
            private int $submissionId;
            private int $reviewerId;
            private string $dateCompleted;

            public function __construct(int $id, int $submissionId, int $reviewerId, string $dateCompleted) {
                $this->id = $id;
                $this->submissionId = $submissionId;
                $this->reviewerId = $reviewerId;
                $this->dateCompleted = $dateCompleted;
            }

            public function getId(): int { return $this->id; }
            public function getSubmissionId(): int { return $this->submissionId; }
            public function getReviewerId(): int { return $this->reviewerId; }
            public function getDateCompleted(): string { return $this->dateCompleted; }
        };

        $this->mocks['review_' . $reviewId] = $review;
        return $review;
    }

    /**
     * Create a temporary test file
     *
     * @param string $filename
     * @param string $content
     * @return string Full path to created file
     */
    protected function createTestFile(string $filename, string $content = ''): string
    {
        $tmpDir = TESTS_DIR . '/tmp';
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $filepath = $tmpDir . '/' . $filename;
        file_put_contents($filepath, $content);

        return $filepath;
    }

    /**
     * Get a fixture file path
     *
     * @param string $filename
     * @return string
     */
    protected function getFixture(string $filename): string
    {
        return FIXTURES_DIR . '/' . $filename;
    }

    /**
     * Assert that a PDF file is valid
     *
     * @param string $pdfContent
     * @param string $message
     */
    protected function assertValidPDF(string $pdfContent, string $message = ''): void
    {
        $this->assertStringStartsWith('%PDF-', $pdfContent, $message ?: 'PDF content should start with PDF header');
        $this->assertStringContainsString('%%EOF', $pdfContent, $message ?: 'PDF content should end with EOF marker');
        $this->assertGreaterThan(100, strlen($pdfContent), $message ?: 'PDF content should have substantial size');
    }

    /**
     * Assert that a certificate code is valid format
     *
     * @param string $code
     * @param string $message
     */
    protected function assertValidCertificateCode(string $code, string $message = ''): void
    {
        $this->assertMatchesRegularExpression(
            '/^[A-F0-9]{8,32}$/',
            $code,
            $message ?: 'Certificate code should be 8-32 uppercase hex characters'
        );
    }

    /**
     * Get OJS version being tested
     *
     * @return string
     */
    protected function getOJSVersion(): string
    {
        return defined('OJS_VERSION') ? OJS_VERSION : '3.5';
    }

    /**
     * Check if current OJS version matches
     *
     * @param string $version Version to check (e.g., '3.5')
     * @return bool
     */
    protected function isOJSVersion(string $version): bool
    {
        return version_compare($this->getOJSVersion(), $version, '>=') &&
               version_compare($this->getOJSVersion(), sprintf('%.1f', (float)$version + 0.1), '<');
    }

    /**
     * Skip test if OJS version doesn't match
     *
     * @param string $version Minimum required version
     * @param string $message
     */
    protected function requireOJSVersion(string $version, ?string $message = null): void
    {
        if (version_compare($this->getOJSVersion(), $version, '<')) {
            $this->markTestSkipped(
                $message ?: "This test requires OJS $version or higher"
            );
        }
    }

    /**
     * Skip test if OJS version is too new
     *
     * @param string $version Maximum version
     * @param string $message
     */
    protected function requireOJSVersionBelow(string $version, ?string $message = null): void
    {
        if (version_compare($this->getOJSVersion(), $version, '>=')) {
            $this->markTestSkipped(
                $message ?: "This test requires OJS below version $version"
            );
        }
    }
}
