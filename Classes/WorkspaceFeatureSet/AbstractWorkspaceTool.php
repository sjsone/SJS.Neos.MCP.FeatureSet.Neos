<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\Neos\WorkspaceFeatureSet;

use Neos\ContentRepository\Core\SharedModel\Workspace\WorkspaceName;
use Neos\Flow\Annotations as Flow;
use Psr\Log\LoggerInterface;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\Domain\MCP\Tool;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\Domain\MCP\ToolConstructor;
use Neos\Neos\FrontendRouting\SiteDetection\SiteDetectionResult;

abstract class AbstractWorkspaceTool extends Tool implements ToolConstructor
{
    #[Flow\Inject(name: "SJS.Flow.MCP:MCPLogger", lazy: false)]
    protected LoggerInterface $logger;

    /**
     * Extract the site detection result from the current HTTP request.
     */
    protected function getSiteDetectionResult(ServerContext $serverContext): SiteDetectionResult
    {
        return SiteDetectionResult::fromRequest($serverContext->request->getHttpRequest());
    }

    /**
     * Extract the workspace name string from tool input.
     *
     * @param array<string,mixed> $input
     */
    protected function retrieveName(array $input): string
    {
        return $input["name"];
    }

    /**
     * Extract and resolve a WorkspaceName value object from tool input.
     *
     * @param array<string,mixed> $input
     */
    protected function getWorkspaceName(array $input): WorkspaceName
    {
        return WorkspaceName::fromString($this->retrieveName($input));
    }

    /**
     * Execute a closure within a try/catch that logs errors and returns a safe
     * text Content on failure. Use in write tools to avoid raw exceptions
     * reaching the MCP client.
     */
    protected function runSafely(\Closure $fn): Content
    {
        try {
            /** @var Content $result */
            $result = $fn();
            return $result;
        } catch (\Exception $e) {
            $this->logger->error('Workspace operation failed', ['exception' => $e]);
            return Content::text($e->getMessage());
        }
    }
}
