(($) => {
  $(() => {
    // custom messages tabs
    $(".account-menu li:not(#candidate_left_messages_link)").click(function () {
      $("#candidate_left_messages_link").removeClass("active");
      $("#messages").hide();
    });
    $(".account-menu li:not(#employer_left_messages_link)").click(function () {
      $("#employer_left_messages_link").removeClass("active");
      $("#mentor_messages").hide();
    });

    var originalDashboardTabLoad = cs_dashboard_tab_load;

    // Override the function
    cs_dashboard_tab_load = function (
      tabid,
      type,
      admin_url,
      uid,
      pkg_array,
      page_id_all
    ) {
      var current_url =
        location.protocol + "//" + location.host + location.pathname;

      if (type == "candidate" && tabid == "messages") {
        cs_data_loader_load("#candidate-dashboard .main-cs-loader");

        var dataString = "cs_uid=" + uid + "&action=cs_ajax_candidate_messages";

        if (typeof ajaxRequest != "undefined") {
          ajaxRequest.abort();
        }

        ajaxRequest = jQuery.ajax({
          type: "POST",
          url: admin_url,
          data: dataString,
          success: function (response) {
            // Create the container if it doesn't exist
            if ($("#messages").length == 0) {
              $("#candidate-dashboard").append(
                '<div id="messages" class="dashboard-tab-content" style="display:none;"></div>'
              );
            }

            $("#messages").html(response);
            jQuery("#candidate_left_dashboard_link").removeClass("active");

            jQuery("#candidate_left_resume_link").removeClass("active");

            jQuery("#candidate_left_shortlisted_jobs_link").removeClass(
              "active"
            );

            jQuery("#candidate_left_applied_jobs_link").removeClass("active");

            jQuery("#candidate_left_cv_link").removeClass("active");

            jQuery("#candidate_left_change_password_link").removeClass(
              "active"
            );

            jQuery("#candidate_left_job_alerts_link").removeClass("active"); // TODO: change this so that it moved to addon job alert

            jQuery("#candidate_left_profile_link").removeClass("active");

            jQuery("#candidate_left_received_messages_link").removeClass(
              "active"
            );

            jQuery("#candidate_left_sent_messages_link").removeClass("active");

            jQuery("#candidate_left_membership_packages_link").removeClass(
              "active"
            );

            jQuery("#candidate_left_background_checks_link").removeClass(
              "active"
            );

            jQuery("#candidate_left_transactions_link").removeClass("active");

            jQuery("#candidate_left_featured_packages_link").removeClass(
              "active"
            );

            jQuery("#candidate_left_zoom_meetings_link").removeClass("active");
            jQuery("#candidate_profile_click_link_id").removeClass("active");
            $("#candidate_left_messages_link").addClass("active");

            jQuery("#received_messages").hide();

            jQuery("#sent_messages").hide();

            jQuery("#dashboard").hide();

            jQuery("#profile").hide();

            jQuery("#resume").hide();

            jQuery("#applied-jobs").hide();

            jQuery("#cv").hide();

            jQuery("#packages").hide();

            jQuery("#transactions").hide();

            jQuery("#background_checks").hide();

            jQuery("#change_password").hide();

            jQuery("#job-alerts").hide(); // TODO: change this so that it moved to addon job alert

            jQuery("#shortlisted-job").hide();

            jQuery("#zoom-meetings").hide();

            jQuery("#cv_featured_packages").hide();

            jQuery("#candidate-dashboard .main-cs-loader").html("");

            $("#messages").show();

            window.history.pushState(
              null,
              null,
              current_url + "?profile_tab=messages"
            );

            jQuery("#candidate_left_resume_link #inner-links").slideUp();

            jQuery("#candidate_left_messages_link #inner-links").slideUp();

            $("#candidate-dashboard .main-cs-loader").html("");
          },
        });
      } else if (type == "employer" && tabid == "mentormessages") {
        cs_data_loader_load("#employer-dashboard .main-cs-loader");

        var dataString = "cs_uid=" + uid + "&action=cs_ajax_employer_messages";

        if (typeof ajaxRequest != "undefined") {
          ajaxRequest.abort();
        }

        ajaxRequest = jQuery.ajax({
          type: "POST",
          url: admin_url,
          data: dataString,
          success: function (response) {
            // Create the container if it doesn't exist
            if ($("#mentor_messages").length == 0) {
              $("#employer-dashboard").append(
                '<div id="mentor_messages" class="dashboard-tab-content" style="display:none;"></div>'
              );
            }

            $("#mentor_messages").html(response);
            jQuery("#employer_left_dashboard_link").removeClass("active");

            jQuery("#employer_left_jobs_link").removeClass("active");

            jQuery("#employer_left_transactions_link").removeClass("active");

            jQuery("#employer_left_resumes_link").removeClass("active");

            jQuery("#employer_left_packages_link").removeClass("active");

            jQuery("#employer_left_postjobs_link").removeClass("active");

            jQuery("#employer_left_change_password_link").removeClass("active");

            jQuery("#employer_left_job_alerts_link").removeClass("active");

            jQuery("#employer_left_profile_link").removeClass("active");

            jQuery("#employer_left_received_messages_link").removeClass(
              "active"
            );

            jQuery("#employer_left_sent_messages_link").removeClass("active");

            jQuery("#employer_left_all_candidates_link").removeClass("active");

            jQuery("#employer_left_postjobs_chinese").removeClass("active");

            jQuery("#employer_left_zoom_meetings_link").removeClass("active");

            $("#employer_left_messages_link").addClass("active");

            jQuery("#cs-act-tab").hide();

            jQuery("#dashboard").hide();

            jQuery("#jobs").hide();

            jQuery("#transactions").hide();

            jQuery("#resumes").hide();

            jQuery("#packages").hide();

            jQuery("#postjobs").hide();

            jQuery("#postjobs_chinese").hide();

            jQuery("#zoom_meetings").hide();

            jQuery("#all_candidates").hide();

            jQuery("#change_password").hide();

            jQuery("#job-alerts").hide();

            jQuery("#profile").hide();

            jQuery("#received_messages").hide();

            jQuery("#sent_messages").hide();

            $("#mentor_messages").show();

            jQuery("#employer-dashboard .main-cs-loader").html("");

            window.history.pushState(
              null,
              null,
              current_url + "?profile_tab=mentormessages"
            );

            jQuery("#employer_left_messages_link #inner-links").slideUp();
          },
        });
      } else {
        // Call original function for all other tabs
        originalDashboardTabLoad(
          tabid,
          type,
          admin_url,
          uid,
          pkg_array,
          page_id_all
        );
      }
    };

    function checkInitialTab() {
      var urlParams = new URLSearchParams(window.location.search);
      var profileTab = urlParams.get("profile_tab");

      if (profileTab === "messages") {
        cs_dashboard_tab_load(
          "messages",
          "candidate",
          customChatVars.ajaxurl,
          customChatVars.uid
        );
      } else if (profileTab === "mentormessages") {
        cs_dashboard_tab_load(
          "mentormessages",
          "employer",
          customChatVars.ajaxurl,
          customChatVars.uid
        );
      }
    }

    checkInitialTab();

    // $("#floatingBtn").click(function (e) {
    //   e.stopPropagation();

    // });

    // Close popup when clicking close button
    $("#closeBtn").click(function () {
      $("#popupForm, #overlay").removeClass("active");
    });

    // Close when clicking overlay
    $("#overlay").click(function () {
      $("#popupForm, #overlay").removeClass("active");
    });

    // // Prevent closing when clicking inside popup
    // $("#popupForm").click(function (e) {
    //   e.stopPropagation();
    // });

    // Close when pressing Escape key
    $(document).keydown(function (e) {
      if (e.key === "Escape" && $("#popupForm").hasClass("active")) {
        $("#popupForm, #overlay").removeClass("active");
      }
    });

    $("#sendmessage").submit(function (e) {
      e.preventDefault();

      var $this = $(this);

      let message = jQuery("#message").val();

      let receiver_id = jQuery("#receiver_id").val();

      let ajaxurl = customChatVars.ajaxurl;

      var process_loader_spinner = customChatVars.process_loader_spinner;

      var success_icon = customChatVars.success_icon;

      jQuery("#message").siblings(".alert").remove();

      jQuery.ajax({
        type: "post",

        url: ajaxurl,

        dataType: "json",

        data: {
          action: "jsl_contact_host",

          receiver_id: receiver_id,

          message: message,
        },

        beforeSend: function () {
          $this

            .find("i")

            .removeClass("fa-paper-plane")

            .addClass(process_loader_spinner);
        },

        success: function (response) {
          jQuery("#message").siblings(".alert").remove();

          if (response.success) {
            jQuery("#message").before(
              "<p class='alert alert-success'>" + response.data + "</p>"
            );

            jQuery("#message").hide();

            setTimeout(() => {
              jQuery("#modal-contact-host").modal("hide");
            }, 1500);
          } else {
            jQuery("#message").before(
              "<p class='alert alert-danger'>" + response.data + "</p>"
            );

            $this

              .find("i")

              .removeClass(process_loader_spinner)

              .addClass("fa-paper-plane");
          }
        },

        complete: function () {
          $this

            .find("i")

            .removeClass(process_loader_spinner)

            .addClass(success_icon);
        },

        error: function (xhr, status, error) {
          jQuery("#message").siblings(".alert").remove();

          jQuery("#message").before(
            "<p class='alert alert-danger'>An error occurred. Please try again later.</p>"
          );

          console.log("Error: " + error);
        },
      });
    });

    var lastMessageId = 0;

    var pollInterval = null;

    var isPollingActive = false;

    function pollMessages(user_id) {
      let ajaxurl = customChatVars.ajaxurl;

      if (!isPollingActive) {
        isPollingActive = true;

        pollInterval = setInterval(function () {
          jQuery.ajax({
            url: ajaxurl,

            type: "POST",

            dataType: "json",

            data: {
              action: "fetch_new_messages",

              user_id: user_id,

              last_message_id: lastMessageId,
            },

            success: function (response) {
              if (response.success) {
                jQuery(".all-messages-block").append(response.data);

                // Update the last message ID to the latest one

                lastMessageId = jQuery(
                  "#chat-messages .last-message-id:last"
                ).data("message-id");

                var chatMessages = jQuery(".all-messages-block");

                chatMessages.scrollTop(chatMessages[0].scrollHeight);
              }
            },
          });
        }, 5000);
      }
    }

    function stopPolling() {
      if (pollInterval) {
        clearInterval(pollInterval);

        isPollingActive = false;
      }
    }

    // Event handler for clicking on a user

    $(document).on("click", ".message-user", function (e) {
      e.preventDefault();

      var user_id = jQuery(this).data("user-id");

      let ajaxurl = customChatVars.ajaxurl;

      jQuery(".message-user").removeClass("selected");

      jQuery(this).addClass("selected");

      jQuery("#chat-messages").html(
        '<div class="message-loader"><div class="loader-spinner"></div></div>'
      );

      jQuery.ajax({
        url: ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "fetch_chat_messages",

          user_id: user_id,
        },

        success: function (response) {
          if (response.success) {
            jQuery("#chat-messages").html(response.data);

            var chatMessages = jQuery(".all-messages-block");

            chatMessages.scrollTop(chatMessages[0].scrollHeight);

            lastMessageId = jQuery("#chat-messages .last-message-id:last").data(
              "message-id"
            );
          } else {
            jQuery("#chat-messages").html(
              "<p>No messages found with this user.</p>"
            );
          }
        },
      });

      stopPolling();

      pollMessages(user_id);
    });

    $(document).on("click", ".open-msg-box", function (e) {
      e.preventDefault();
      $("#popupForm, #overlay").toggleClass("active");
      var user_id = jQuery(this).data("user-id");
      let ajaxurl = customChatVars.ajaxurl;
      //jQuery(".message-user").removeClass("selected");
      //jQuery(this).addClass("selected");
      jQuery("#chat-messages").html(
        '<div class="message-loader"><div class="loader-spinner"></div></div>'
      );

      jQuery.ajax({
        url: ajaxurl,
        type: "POST",
        dataType: "json",
        data: {
          action: "fetch_chat_messages",
          user_id: user_id,
        },

        success: function (response) {
          if (response.success) {
            jQuery("#chat-messages").html(response.data);
            var chatMessages = jQuery(".all-messages-block");
            chatMessages.scrollTop(chatMessages[0].scrollHeight);
            lastMessageId = jQuery("#chat-messages .last-message-id:last").data(
              "message-id"
            );
          } else {
            jQuery("#chat-messages").html("<p>No messages yet.</p>");
          }
        },
      });

      stopPolling();
      pollMessages(user_id);
    });

    $("#user-name-link").on("click", function (event) {
      event.stopPropagation();
    });

    // Event handler for sending a message

    $(document).on("click", "#send-homey-message", function (e) {
      e.preventDefault();

      var message = jQuery("#chat-input").val();
      console.log(message);
      var recipient_id =
        jQuery(".message-user.selected").data("user-id") ||
        jQuery(".mentor-message-box").data("user-id");

      let ajaxurl = customChatVars.ajaxurl;

      if (!message.trim()) {
        alert("Please enter a message.");

        return;
      }

      stopPolling();

      jQuery.ajax({
        url: ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "send_chat_message",

          message: message,

          recipient_id: recipient_id,
        },

        success: function (response) {
          if (response.success) {
            jQuery(".all-messages-block").append(response.data);

            jQuery(".no-msg").hide();

            jQuery("#chat-input").val("");

            lastMessageId = jQuery("#chat-messages .last-message-id:last").data(
              "message-id"
            );

            pollMessages(recipient_id);

            var chatMessages = jQuery(".all-messages-block");

            chatMessages.scrollTop(chatMessages[0].scrollHeight);
          } else {
            alert(response.data);
          }
        },
      });
    });

    $(document).on("click", "#hide-listing-details", function (e) {
      e.preventDefault();

      jQuery(".messaging-block .hide-listing-col").hide();

      jQuery(".messaging-block .message-details-block").css("width", "100%");
    });

    $(document).on("click", "#hide-booking-details", function (e) {
      e.preventDefault();

      jQuery(".messaging-block .hide-booking-col").hide();

      jQuery(".messaging-block .message-details-block").css("width", "100%");
    });

    $(document).on("input", "#message-search", function () {
      var searchTerm = jQuery(this).val().toLowerCase();

      jQuery(".all-messages-block").each(function () {
        var messagesFound = false;

        jQuery(this)
          .find(".message-user-info")

          .each(function () {
            var messageElement = jQuery(this).find(".last-message-id");

            var messageText = messageElement.text();

            var senderNameElement = jQuery(this).find(".user-name");

            var senderName = senderNameElement.text();

            var messageTimeElement = jQuery(this).find(".message-time");

            var messageTime = messageTimeElement.text();

            // Reset the message and sender name HTML

            messageElement.html(messageText);

            senderNameElement.html(senderName);

            messageTimeElement.html(messageTime);

            // Check for matches

            if (
              messageText.toLowerCase().includes(searchTerm) ||
              senderName.toLowerCase().includes(searchTerm) ||
              messageTime.toLowerCase().includes(searchTerm)
            ) {
              jQuery(this).show();

              messagesFound = true;

              // Highlight matching text in message

              if (searchTerm) {
                var regex = new RegExp("(" + searchTerm + ")", "gi");

                messageElement.html(
                  messageText.replace(
                    regex,

                    '<span class="searched-message-highlight">$1</span>'
                  )
                );
              }

              // Highlight matching text in sender name

              if (searchTerm) {
                var senderRegex = new RegExp("(" + searchTerm + ")", "gi");

                senderNameElement.html(
                  senderName.replace(
                    senderRegex,

                    '<span class="searched-message-highlight">$1</span>'
                  )
                );
              }

              // Highlight matching text in Time

              if (searchTerm) {
                var timeRegex = new RegExp("(" + searchTerm + ")", "gi");

                messageTimeElement.html(
                  messageTime.replace(
                    timeRegex,

                    '<span class="searched-message-highlight">$1</span>'
                  )
                );
              }
            } else {
              jQuery(this).hide();
            }
          });

        if (!messagesFound) {
          jQuery(this).find(".message-date").hide();
        } else {
          jQuery(this).find(".message-date").show();
        }
      });
    });

    //make message favourite

    $(document).on("click", ".favorite-icon", function (e) {
      e.preventDefault();

      var $this = jQuery(this);

      var message_id = $this.data("message-id");

      var is_favorite = $this.hasClass("fas") ? 0 : 1;

      let ajaxurl = customChatVars.ajaxurl;

      jQuery.ajax({
        url: ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "toggle_favorite_message",

          message_id: message_id,

          is_favorite: is_favorite,
        },

        success: function (response) {
          if (response.success) {
            // Toggle the heart icon

            if (is_favorite) {
              $this.removeClass("far").addClass("fas");
            } else {
              $this.removeClass("fas").addClass("far");
            }
          } else {
            alert("Failed to update favorite status.");
          }
        },

        error: function () {
          alert("An error occurred. Please try again.");
        },
      });
    });

    //Report as spam

    $(document).on("click", ".btn-report-spam", function (e) {
      e.preventDefault();

      e.stopPropagation();

      var $this = $(this);

      var user_id = $this.data("user-id");

      let ajaxurl = customChatVars.ajaxurl;

      jQuery.ajax({
        url: ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "report_conversation_as_spam",

          user_id: user_id,
        },

        success: function (response) {
          if (response.success) {
            if ($(".message-user.selected").data("user-id") == user_id) {
              $(".messaging-block").html(
                "<p>This conversation has been reported as spam.</p>"
              );
            }

            $(".message-user[data-user-id='" + user_id + "']").remove();
          }
        },

        error: function () {},
      });
    });

    // Archive a conversation

    $(document).on("click", ".btn-report-archive", function (e) {
      e.preventDefault();

      e.stopPropagation();

      var $this = $(this);

      var user_id = $this.data("user-id");

      let ajaxurl = customChatVars.ajaxurl;

      jQuery.ajax({
        url: ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "archive_conversation",

          user_id: user_id,
        },

        success: function (response) {
          if (response.success) {
            if ($(".message-user.selected").data("user-id") == user_id) {
              $(".messaging-block").html(
                "<p>This conversation has been moved to archive.</p>"
              );
            }

            $(".message-user[data-user-id='" + user_id + "']").remove();
          }
        },

        error: function () {},
      });
    });

    // Block a conversation

    $(document).on("click", ".btn-report-block", function (e) {
      e.preventDefault();

      e.stopPropagation();

      var $this = $(this);

      var user_id = $this.data("user-id");

      let ajaxurl = customChatVars.ajaxurl;

      jQuery.ajax({
        url: ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "block_conversation",

          user_id: user_id,
        },

        success: function (response) {
          if (response.success) {
            if ($(".message-user.selected").data("user-id") == user_id) {
              $(".messaging-block").html(
                "<p>This conversation has been moved to blocked.</p>"
              );
            }

            $(".message-user[data-user-id='" + user_id + "']").remove();
          }
        },

        error: function () {},
      });
    });

    // Move to Inbox

    $(document).on("click", ".btn-move-inbox", function (e) {
      e.preventDefault();

      e.stopPropagation();

      var $this = $(this);

      var user_id = $this.data("user-id");

      let ajaxurl = customChatVars.ajaxurl;

      jQuery.ajax({
        url: ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "move_conversation_to_inbox",

          user_id: user_id,
        },

        success: function (response) {
          if (response.success) {
            if ($(".message-user.selected").data("user-id") == user_id) {
              $("#chat-messages").html(
                "<p>This conversation has been moved to inbox.</p>"
              );
            }

            $(".message-user[data-user-id='" + user_id + "']").remove();
          } else {
            alert("Failed to move conversation to inbox.");
          }
        },

        error: function () {
          alert("An error occurred. Please try again.");
        },
      });
    });

    // Toggle msg buttons

    $(document).on("click", "#toggle-inbox-msg", function (e) {
      e.preventDefault();

      var $this = $(this);

      jQuery.ajax({
        url: customChatVars.ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "fetch_regular_conversations",
        },

        success: function (response) {
          if (response.success) {
            // Update the conversation list

            $(".message-users-list ul").html(response.data);

            $("#toggle-inbox-msg").hide();

            $("#toggle-spam, #toggle-archive-msg, #toggle-blocked-msg").show();
          }
        },

        error: function () {},
      });
    });

    $(document).on("click", "#toggle-spam", function (e) {
      e.preventDefault();

      var $this = $(this);

      jQuery.ajax({
        url: customChatVars.ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "fetch_spam_conversations",
        },

        success: function (response) {
          if (response.success) {
            // Update the conversation list

            $(".message-users-list ul").html(response.data);

            $("#toggle-spam").hide();

            $(
              "#toggle-inbox-msg, #toggle-archive-msg, #toggle-blocked-msg"
            ).show();
          }
        },

        error: function () {},
      });
    });

    // Toggle Archive Conversations

    $(document).on("click", "#toggle-archive-msg", function (e) {
      e.preventDefault();

      var $this = $(this);

      jQuery.ajax({
        url: customChatVars.ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "fetch_archive_conversations",
        },

        success: function (response) {
          if (response.success) {
            $(".message-users-list ul").html(response.data);

            $("#toggle-archive-msg").hide();

            $("#toggle-inbox-msg, #toggle-spam, #toggle-blocked-msg").show();
          }
        },

        error: function () {},
      });
    });

    // Toggle Blocked Conversations

    $(document).on("click", "#toggle-blocked-msg", function (e) {
      e.preventDefault();

      var $this = $(this);

      jQuery.ajax({
        url: customChatVars.ajaxurl,

        type: "POST",

        dataType: "json",

        data: {
          action: "fetch_blocked_conversations",
        },

        success: function (response) {
          if (response.success) {
            $(".message-users-list ul").html(response.data);

            $("#toggle-blocked-msg").hide();

            $("#toggle-inbox-msg, #toggle-spam, #toggle-archive-msg").show();
          }
        },

        error: function () {},
      });
    });
  });
})(jQuery);
