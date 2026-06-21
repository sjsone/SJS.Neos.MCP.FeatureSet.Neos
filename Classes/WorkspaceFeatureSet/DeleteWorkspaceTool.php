<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\Neos\WorkspaceFeatureSet;

use Neos\Flow\Annotations as Flow;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use Neos\Neos\Domain\Service\WorkspaceService;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;
use SJS\Flow\MCP\JsonSchema\StringSchema;


class DeleteWorkspaceTool extends AbstractWorkspaceTool
{
    #[Flow\Inject]
    protected WorkspaceService $workspaceService;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'delete_workspace',
            description: 'Delete a workspace',
            inputSchema: new ObjectSchema(properties: [
                'name' => (new StringSchema(description: "technical name of the workspace to be deleted"))->required(),
            ]),
            annotations: new Annotations(
                title: 'Delete Workspace',
                destructiveHint: true
            ),
            featureSet: $featureSet
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    public function run(ServerContext $serverContext, array $input): Content
    {
        $workspaceNameString = $this->retrieveName($input);
        $workspaceName = $this->getWorkspaceName($input);

        return $this->runSafely(function () use ($serverContext, $workspaceNameString, $workspaceName) {
            $siteDetection = $this->getSiteDetectionResult($serverContext);

            $this->workspaceService->deleteWorkspace(
                $siteDetection->contentRepositoryId,
                $workspaceName
            );

            return Content::structuredWithFallback([
                'status' => 'success',
                'message' => "Workspace '{$workspaceNameString}' deleted successfully",
            ]);
        });
    }
}
