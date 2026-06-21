<?php
declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\Neos\WorkspaceFeatureSet;

use Neos\ContentRepository\Core\Feature\WorkspacePublication\Command\PublishWorkspace;
use Neos\ContentRepositoryRegistry\ContentRepositoryRegistry;
use Neos\Flow\Annotations as Flow;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Flow\MCP\JsonSchema\StringSchema;

class PublishWorkspaceTool extends AbstractWorkspaceTool
{
    #[Flow\Inject]
    protected ContentRepositoryRegistry $contentRepositoryRegistry;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'publish_workspace',
            description: 'Publishes all changes in a workspace to its base workspace (e.g. live). Be aware of eventual consistency so let some seconds pass before reading again.',
            inputSchema: new ObjectSchema(properties: [
                'name' => (new StringSchema(description: "technical name of the workspace to publish"))->required(),
            ]),
            annotations: new Annotations(
                title: 'Publish Workspace'
            ),
            featureSet: $featureSet
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    public function run(ServerContext $serverContext, array $input): Content
    {
        $workspaceNameString = $input['name'];
        $workspaceName = $this->getWorkspaceName($input);

        return $this->runSafely(function () use ($serverContext, $workspaceNameString, $workspaceName) {
            $siteDetection = $this->getSiteDetectionResult($serverContext);
            $contentRepository = $this->contentRepositoryRegistry->get($siteDetection->contentRepositoryId);

            $command = PublishWorkspace::create($workspaceName);
            $contentRepository->handle(command: $command);

            return Content::structuredWithFallback([
                'status' => 'success',
                'message' => "Workspace '{$workspaceNameString}' published successfully.",
                'workspace_name' => $workspaceNameString,
            ]);
        });
    }
}
