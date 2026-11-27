<?php
/*!
* Hybridauth
* https://hybridauth.github.io | https://github.com/hybridauth/hybridauth
*  (c) 2017 Hybridauth authors | https://hybridauth.github.io/license.html
*/

namespace Hybridauth\Provider;

use Hybridauth\Adapter\OAuth2;
use Hybridauth\Exception\UnexpectedApiResponseException;
use Hybridauth\Data;
use Hybridauth\User;

/**
 * Auth0 OAuth2 provider adapter.
 */
class Auth0 extends OAuth2
{
    /**
     * {@inheritdoc}
     */
    protected $scope = 'openid profile email';

    /**
     * {@inheritdoc}
     */
    protected function initialize()
    {
        $domain = $this->config->get('domain');
        if (empty($domain)) {
            $domain = $this->config->filter('keys')->get('domain');
        }
        if (!empty($domain)) {
            $domain = trim($domain);
            $domain = preg_replace('#^https?://#i', '', $domain);
            $domain = rtrim($domain, '/');
            $this->apiBaseUrl       = 'https://' . $domain . '/';
            $this->authorizeUrl     = 'https://' . $domain . '/authorize';
            $this->accessTokenUrl   = 'https://' . $domain . '/oauth/token';
        }

        parent::initialize();
    }

    /**
     * {@inheritdoc}
     */
    public function getUserProfile()
    {
        $response = $this->apiRequest('userinfo');

        $data = new Data\Collection($response);

        if (!$data->exists('sub')) {
            throw new UnexpectedApiResponseException('Provider API returned an unexpected response.');
        }

        $userProfile = new User\Profile();

        $userProfile->identifier    = $data->get('sub');
        $userProfile->displayName   = $data->get('name') ?: $data->get('nickname');
        $userProfile->firstName     = $data->get('given_name') ?: $data->get('nickname');
        $userProfile->lastName      = $data->get('family_name') ?: '';
        $userProfile->photoURL      = $data->get('picture');
        $userProfile->profileURL    = '';
        $userProfile->email         = $data->get('email');
        $userProfile->emailVerified = $data->get('email_verified') ? $data->get('email') : '';
        $userProfile->gender        = $data->get('gender') ?: '';

        return $userProfile;
    }
}
