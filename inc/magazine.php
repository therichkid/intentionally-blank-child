<?php
add_action("rest_api_init", function () {
  register_rest_route("custom/v1", "/magazin/toc", [
    "methods" => WP_REST_Server::READABLE,
    "permission_callback" => "__return_true",
    "callback" => function () {
      $pdf = get_field("toc", "magazin-einstellungen");

      if (empty($pdf)) {
        $pdf = get_field("toc", "option");
      }

      if (empty($pdf)) {
        return new WP_REST_Response(["toc" => null], 404);
      }

      if (is_array($pdf)) {
        $attachment_id = (int) ($pdf["ID"] ?? ($pdf["id"] ?? 0));
      } elseif (is_numeric($pdf)) {
        $attachment_id = (int) $pdf;
      } else {
        $attachment_id = (int) attachment_url_to_postid((string) $pdf);
      }

      $url = $attachment_id
        ? wp_get_attachment_url($attachment_id)
        : (is_string($pdf)
          ? $pdf
          : null);
      $file = $attachment_id ? get_attached_file($attachment_id) : null;
      $mime = $attachment_id ? get_post_mime_type($attachment_id) : null;

      if (!$url || ($mime && $mime !== "application/pdf")) {
        return new WP_REST_Response(["toc" => null], 404);
      }

      return new WP_REST_Response(
        [
          "id" => $attachment_id ?: null,
          "title" => $attachment_id ? get_the_title($attachment_id) : null,
          "filename" => $file ? basename($file) : null,
          "url" => $url,
          "filesize" => $file && file_exists($file) ? filesize($file) : null,
          "modified" => $attachment_id
            ? get_post_modified_time("c", true, $attachment_id)
            : null,
        ],
        200,
      );
    },
  ]);
});
