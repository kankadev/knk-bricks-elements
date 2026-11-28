<?php
/**
 * GitHub Updater Class
 * 
 * Enables automatic updates from a GitHub repository
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class KNK_Bricks_Elements_GitHub_Updater {
    private $slug;
    private $plugin_data;
    private $username;
    private $repo;
    private $plugin_file;
    private $github_api_result;

    /**
     * Constructor
     * 
     * @param string $plugin_file
     * @param string $github_username
     * @param string $github_repo
     */
    public function __construct($plugin_file, $github_username, $github_repo) {
        $this->plugin_file = $plugin_file;
        $this->username = $github_username;
        $this->repo = $github_repo;

        add_filter('pre_set_site_transient_update_plugins', array($this, 'check_update'));
        add_filter('plugins_api', array($this, 'plugin_popup'), 10, 3);
        add_filter('upgrader_source_selection', array($this, 'select_source'), 10, 4);
        
        // Read raw headers during bootstrap; translating here runs before init.
        $this->plugin_data = get_plugin_data($this->plugin_file, false, false);
        $this->slug = plugin_basename($this->plugin_file);
    }

    /**
     * Get repository info from GitHub
     * 
     * @return array|false
     */
    private function get_repository_info() {
        if (!empty($this->github_api_result)) {
            return $this->github_api_result;
        }

        $url = "https://api.github.com/repos/{$this->username}/{$this->repo}/releases/latest";
        
        $response = wp_remote_get($url, array(
            'headers' => array('Accept' => 'application/vnd.github+json'),
            'redirection' => 0,
            'timeout' => 10,
        ));

        if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) {
            return false;
        }

        $result = json_decode(wp_remote_retrieve_body($response));
        
        if (!is_object($result) || !empty($result->draft) || !empty($result->prerelease)
            || !preg_match('/^v[0-9]+\.[0-9]+\.[0-9]+$/D', $result->tag_name ?? '')
            || ($result->zipball_url ?? '') !== "https://api.github.com/repos/{$this->username}/{$this->repo}/zipball/{$result->tag_name}") {
            return false;
        }
        
        $this->github_api_result = $result;
        return $result;
    }

    /**
     * Check for plugin updates
     * 
     * @param object $transient
     * @return object
     */
    public function check_update($transient) {
        if (empty($transient->checked)) {
            return $transient;
        }

        $repository_info = $this->get_repository_info();
        if (false === $repository_info || !is_object($repository_info)) {
            return $transient;
        }

        $current_version = $this->plugin_data['Version'];
        $remote_version = isset($repository_info->tag_name) ? ltrim($repository_info->tag_name, 'v') : '';
        
        if (empty($remote_version)) {
            return $transient;
        }

        if (version_compare($current_version, $remote_version, '<')) {
            $download_url = isset($repository_info->zipball_url) ? $repository_info->zipball_url : '';
            
            if (empty($download_url)) {
                return $transient;
            }
            

            $transient->response[$this->slug] = (object) array(
                'slug' => $this->repo,
                'plugin' => $this->slug,
                'new_version' => $remote_version,
                'url' => $this->plugin_data['PluginURI'],
                'package' => $download_url,
            );
        }

        return $transient;
    }

    /**
     * Show plugin information in the plugins page
     * 
     * @param false|object|array $result
     * @param string $action
     * @param object $args
     * @return object
     */
    public function plugin_popup($result, $action, $args) {
        if ('plugin_information' !== $action || ($args->slug ?? '') !== $this->repo) {
            return $result;
        }

        $repository_info = $this->get_repository_info();
        if (false === $repository_info || !is_object($repository_info)) {
            return $result;
        }

        $plugin_data = $this->plugin_data;
        $remote_version = isset($repository_info->tag_name) ? ltrim($repository_info->tag_name, 'v') : '';
        
        if (empty($remote_version)) {
            return $result;
        }

        $plugin_info = (object) array(
            'name' => $plugin_data['Name'],
            'slug' => $this->repo,
            'version' => $remote_version,
            'author' => $plugin_data['Author'],
            'author_profile' => $plugin_data['AuthorURI'],
            'homepage' => $plugin_data['PluginURI'],
            'requires' => $plugin_data['RequiresWP'] ?? '',
            'requires_php' => $plugin_data['RequiresPHP'] ?? '',
            'downloaded' => 0,
            'last_updated' => isset($repository_info->published_at) ? $repository_info->published_at : '',
            'sections' => array(
                'description' => wp_kses_post($plugin_data['Description']),
                'changelog' => isset($repository_info->body) ? nl2br(esc_html($repository_info->body)) : '',
            ),
            'download_link' => isset($repository_info->zipball_url) ? $repository_info->zipball_url : '',
        );

        return $plugin_info;
    }

    /** Give GitHub source archives the installed plugin's directory before replacement. */
    public function select_source($source, $remote_source, $upgrader, $extra) {
        if (is_wp_error($source) || ($extra['plugin'] ?? '') !== $this->slug) {
            return $source;
        }
        if (file_exists(dirname($this->plugin_file) . '/.git')) {
            return new WP_Error('knk_git_checkout', 'Dieses Entwickler-Checkout bitte über Git aktualisieren.');
        }
        global $wp_filesystem;
        $source = untrailingslashit($source);
        if (!$wp_filesystem->is_file($source . '/' . basename($this->plugin_file))) {
            return new WP_Error('knk_package', 'Die Plugin-Hauptdatei fehlt im Updatepaket.');
        }
        $destination = trailingslashit($remote_source) . dirname($this->slug);
        if ($source !== $destination && !$wp_filesystem->move($source, $destination)) {
            return new WP_Error('knk_directory', 'Das Updatepaket konnte nicht für WordPress vorbereitet werden.');
        }
        return trailingslashit($destination);
    }
}
