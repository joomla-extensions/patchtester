<?php

/**
 * Patch testing component for the Joomla! CMS
 *
 * @copyright  Copyright (C) 2011 - 2012 Ian MacLennan, Copyright (C) 2013 - 2025 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Joomla\Component\Patchtester\Administrator\GitHub;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Patchtester\Administrator\Exception\RateLimitExceeded;
use Joomla\Component\Patchtester\Administrator\Exception\UnexpectedResponse;
use Joomla\Http\Http;
use Joomla\Http\HttpFactory;
use Joomla\Http\Response;
use Joomla\Registry\Registry;

/**
 * Helper class for interacting with the GitHub API.
 *
 * @since  3.0.0
 */
class GitHub
{
    /**
     * The version of the GitHub REST API the requests are written for
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    public const API_VERSION = '2026-03-10';

    /**
     * Options for the connector.
     *
     * @var    Registry
     * @since  3.0.0
     */
    protected $options;
    /**
     * The HTTP client object to use in sending HTTP requests.
     *
     * @var    Http
     * @since  3.0.0
     */
    protected $client;

    /**
     * Constructor.
     *
     * @param   Registry|null  $options  Connector options.
     * @param   Http|null      $client   The HTTP client object.
     *
     * @since   3.0.0
     */
    public function __construct(?Registry $options = null, ?Http $client = null)
    {
        $this->options = $options ?: new Registry();
        $this->client  = $client ?: (new HttpFactory())->getHttp($this->options);
    }

    /**
     * Get the HTTP client for this connector.
     *
     * @return  Http
     *
     * @since   3.0.0
     */
    public function getClient(): Http
    {
        return $this->client;
    }

    /**
     * Get the diff for a pull request.
     *
     * @param   string  $user    The name of the owner of the GitHub repository.
     * @param   string  $repo    The name of the GitHub repository.
     * @param   int     $pullId  The pull request number.
     *
     * @return  Response
     *
     * @since   3.0.0
     */
    public function getDiffForPullRequest(
        string $user,
        string $repo,
        int $pullId
    ): Response {
        $path = "/repos/$user/$repo/pulls/" . $pullId;

        $headers  = ['Accept' => 'application/vnd.github.diff'];
        $prepared = $this->prepareRequest($path, 0, 0, $headers);

        return $this->processResponse(
            $this->client->get($prepared['url'], $prepared['headers'])
        );
    }

    /**
     * Method to build and return a full request URL for the request.
     *
     * This method will add appropriate pagination details if necessary and also prepend the API url to have a complete URL for the request.
     *
     * @param   string  $path     Path to process
     * @param   int     $page     Page to request
     * @param   int     $limit    Number of results to return per page
     * @param   array   $headers  The headers to send with the request
     *
     * @return  array  Associative array containing the prepared URL and request headers
     *
     * @since   3.0.0
     */
    protected function prepareRequest(
        string $path,
        int $page = 0,
        int $limit = 0,
        array $headers = []
    ): array {
        $url = $this->fetchUrl($path, $page, $limit);

        // Ask for the API version the requests are written for, so a new version of the API does not change the responses
        $headers += [
            'Accept'               => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => self::API_VERSION,
        ];

        if ($token = $this->options->get('gh.token', false)) {
            $headers['Authorization'] = "token $token";
        }

        return ['url' => $url, 'headers' => $headers];
    }

    /**
     * Build and return a full request URL.
     *
     * This method will add appropriate pagination details and basic authentication credentials if necessary
     * and also prepend the API url to have a complete URL for the request.
     *
     * @param   string  $path   URL to inflect
     * @param   int     $page   Page to request
     * @param   int     $limit  Number of results to return per page
     *
     * @return  string   The request URL.
     *
     * @since   3.0.0
     */
    protected function fetchUrl($path, $page = 0, $limit = 0)
    {
        // Get a new Uri object using the API URL and given path.
        $uri = new Uri($this->options->get('api.url') . $path);
        // If we have a defined page number add it to the JUri object.
        if ($page > 0) {
            $uri->setVar('page', (int)$page);
        }

        // If we have a defined items per page add it to the JUri object.
        if ($limit > 0) {
            $uri->setVar('per_page', (int)$limit);
        }

        return (string)$uri;
    }

    /**
     * Process the response and return it.
     *
     * @param   Response  $response      The response.
     * @param   int       $expectedCode  The expected response code.
     *
     * @return  Response
     *
     * @throws  UnexpectedResponse
     * @since   3.0.0
     */
    protected function processResponse(
        Response $response,
        int $expectedCode = 200
    ): Response {
        // Validate the response code.
        if ($response->getStatusCode() != $expectedCode) {
            $this->checkRateLimit($response);

            // Decode the error response and throw an exception.
            $body  = json_decode((string) $response->getBody(), false);
            $error = $body->error ?? ($body->message ?? 'Unknown Error');

            throw new UnexpectedResponse(
                $response,
                $error,
                $response->getStatusCode()
            );
        }

        return $response;
    }

    /**
     * Throw an exception with a clear message if GitHub refused the request because of the rate limit.
     *
     * @param   Response  $response  The response.
     *
     * @return  void
     *
     * @throws  RateLimitExceeded
     * @since   __DEPLOY_VERSION__
     */
    protected function checkRateLimit(Response $response): void
    {
        if (!\in_array($response->getStatusCode(), [403, 429], true)) {
            return;
        }

        // A secondary rate limit tells how long to wait before the next request
        if ($response->hasHeader('Retry-After')) {
            $message = Text::sprintf('COM_PATCHTESTER_API_LIMIT_SECONDARY', (int) $response->getHeaderLine('Retry-After'));
        } elseif ($response->getHeaderLine('X-RateLimit-Remaining') === '0') {
            $message = Text::sprintf(
                'COM_PATCHTESTER_API_LIMIT_REACHED',
                HTMLHelper::_('date', (int) $response->getHeaderLine('X-RateLimit-Reset'), Text::_('DATE_FORMAT_LC2'))
            );
        } else {
            return;
        }

        if (!$this->options->get('headers.Authorization')) {
            $message .= ' ' . Text::_('COM_PATCHTESTER_API_LIMIT_NO_TOKEN');
        }

        throw new RateLimitExceeded($response, $message, $response->getStatusCode());
    }

    /**
     * Get the URLs from the Link header of a paginated response.
     *
     * @param   Response  $response  The response.
     *
     * @return  array  The URLs indexed by their relation, e.g. next or last.
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function getLinks(Response $response): array
    {
        $links = [];

        foreach (explode(',', $response->getHeaderLine('Link')) as $link) {
            if (preg_match('/<([^>]+)>\s*;\s*rel="([^"]+)"/', $link, $matches)) {
                $links[$matches[2]] = $matches[1];
            }
        }

        return $links;
    }

    /**
     * Get the number of the last page from the Link header of a paginated response.
     *
     * @param   Response  $response  The response.
     *
     * @return  integer  The number of the last page, 1 if there is only one page.
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function getLastPage(Response $response): int
    {
        $links = self::getLinks($response);

        if (!isset($links['last'])) {
            return 1;
        }

        parse_str((string) parse_url($links['last'], PHP_URL_QUERY), $query);

        return max(1, (int) ($query['page'] ?? 1));
    }

    /**
     * Get a file's contents from a repository.
     *
     * @param   string  $user  The name of the owner of the GitHub repository.
     * @param   string  $repo  The name of the GitHub repository.
     * @param   string  $path  The content path.
     * @param   string  $ref   The name of the commit/branch/tag. Default: the repository’s default branch (usually master)
     *
     * @return  Response
     *
     * @since   3.0.0
     */
    public function getFileContents($user, $repo, $path, $ref = null)
    {
        $path     = "/repos/$user/$repo/contents/$path";
        $prepared = $this->prepareRequest($path);
        if ($ref) {
            $url = new Uri($prepared['url']);
            $url->setVar('ref', $ref);
            $prepared['url'] = (string)$url;
        }

        return $this->processResponse(
            $this->client->get($prepared['url'], $prepared['headers'])
        );
    }

    /**
     * Get the list of modified files for a pull request.
     *
     * @param   string   $user    The name of the owner of the GitHub repository.
     * @param   string   $repo    The name of the GitHub repository.
     * @param   integer  $pullId  The pull request number.
     * @param   integer  $page    The page number, with 100 files on a page.
     *
     * @return  Response
     *
     * @since   3.0.0
     */
    public function getFilesForPullRequest($user, $repo, $pullId, $page = 1)
    {
        // Build the request path, using the largest page size to need as few requests as possible
        $path     = "/repos/$user/$repo/pulls/" . (int)$pullId . '/files';
        $prepared = $this->prepareRequest($path, (int) $page, 100);

        return $this->processResponse(
            $this->client->get($prepared['url'], $prepared['headers'])
        );
    }

    /**
     * Get the paths of the modified files for multiple pull requests with a single request.
     *
     * This uses the GraphQL API, which is only available for authenticated requests.
     *
     * @param   string  $user     The name of the owner of the GitHub repository.
     * @param   string  $repo     The name of the GitHub repository.
     * @param   array   $cursors  The cursor after which to get the files, or null for the first files, indexed by pull request number.
     *
     * @return  Response
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getFilePathsForPullRequests(string $user, string $repo, array $cursors): Response
    {
        $pulls = '';

        foreach ($cursors as $pullId => $cursor) {
            $pulls .= \sprintf(
                ' pull%1$d: pullRequest(number: %1$d) { number files(first: 100, after: %2$s) { nodes { path } pageInfo { hasNextPage endCursor } } }',
                $pullId,
                json_encode($cursor)
            );
        }

        $query = 'query ($user: String!, $repo: String!) { repository(owner: $user, name: $repo) {' . $pulls . ' } }';
        $body  = json_encode(['query' => $query, 'variables' => ['user' => $user, 'repo' => $repo]]);

        $prepared = $this->prepareRequest('/graphql', 0, 0, ['Content-Type' => 'application/json']);

        return $this->processResponse(
            $this->client->post($prepared['url'], $body, $prepared['headers'])
        );
    }

    /**
     * Get a list of the open issues for a repository.
     *
     * @param   string  $user   The name of the owner of the GitHub repository.
     * @param   string  $repo   The name of the GitHub repository.
     * @param   int     $page   The page number from which to get items.
     * @param   int     $limit  The number of items on a page.
     *
     * @return  Response
     *
     * @since   3.0.0
     */
    public function getOpenIssues($user, $repo, $page = 0, $limit = 0)
    {
        $prepared = $this->prepareRequest(
            "/repos/$user/$repo/issues",
            $page,
            $limit
        );

        return $this->processResponse(
            $this->client->get($prepared['url'], $prepared['headers'])
        );
    }

    /**
     * Get a list of the open pull requests for a repository.
     *
     * @param   string  $user   The name of the owner of the GitHub repository.
     * @param   string  $repo   The name of the GitHub repository.
     * @param   int     $page   The page number from which to get items.
     * @param   int     $limit  The number of items on a page.
     *
     * @return  Response
     *
     * @since   3.0.0
     */
    public function getOpenPulls($user, $repo, $page = 0, $limit = 0)
    {
        $prepared = $this->prepareRequest(
            "/repos/$user/$repo/pulls",
            $page,
            $limit
        );

        return $this->processResponse(
            $this->client->get($prepared['url'], $prepared['headers'])
        );
    }

    /**
     * Get an option from the connector.
     *
     * @param   string  $key      The name of the option to get.
     * @param   mixed   $default  The default value if the option is not set.
     *
     * @return  mixed  The option value.
     *
     * @since   3.0.0
     */
    public function getOption($key, $default = null)
    {
        return $this->options->get($key, $default);
    }

    /**
     * Get a single pull request.
     *
     * @param   string  $user    The name of the owner of the GitHub repository.
     * @param   string  $repo    The name of the GitHub repository.
     * @param   int     $pullId  The pull request number.
     *
     * @return  Response
     *
     * @since   3.0.0
     */
    public function getPullRequest($user, $repo, $pullId)
    {
        // Build the request path.
        $path     = "/repos/$user/$repo/pulls/" . (int)$pullId;
        $prepared = $this->prepareRequest($path);

        return $this->processResponse(
            $this->client->get($prepared['url'], $prepared['headers'])
        );
    }

    /**
     * Get the rate limit for the authenticated user.
     *
     * @return  Response
     *
     * @since   3.0.0
     */
    public function getRateLimit()
    {
        $prepared = $this->prepareRequest('/rate_limit');

        return $this->processResponse(
            $this->client->get($prepared['url'], $prepared['headers'])
        );
    }

    /**
     * Set an option for the connector.
     *
     * @param   string  $key    The name of the option to set.
     * @param   mixed   $value  The option value to set.
     *
     * @return  $this
     *
     * @since   3.0.0
     */
    public function setOption($key, $value)
    {
        $this->options->set($key, $value);

        return $this;
    }
}
