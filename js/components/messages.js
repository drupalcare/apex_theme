/**
 * @file
 * APEX Theme message handler.
 *
 * Provides close functionality for Drupal messages with proper Ajax support,
 * error handling, and accessibility features.
 *
 * @copyright Copyright (c) 2025 Flash Web Center, LLC
 * @license   SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @requires core/drupal
 * @requires core/once
 *
 * @param {Object} Drupal
 *   The Drupal global object.
 * @param {Object} drupalSettings
 *   The drupalSettings global object.
 * @param {Function} once
 *   Core's once() function, which marks elements so a behavior runs once each.
 */

(function apexMessagesScript(Drupal, drupalSettings, once) {
  // Ensure namespace exists
  Drupal.apex = Drupal.apex || {};

  /**
   * Configuration constants for message behavior.
   *
   * @constant {Object}
   */
  const CONFIG = {
    selectors: {
      message: '[data-drupal-selector="messages"]',
      container: '[data-drupal-selector="messages-container"]',
      buttonWrapper: 'messages__button',
      closeButton: 'messages__close',
      hiddenClass: 'hidden',
      visuallyHidden: 'visually-hidden',
    },
    animation: {
      removeDelay: 500, // milliseconds after hide animation
    },
    aria: {
      label: Drupal.t('Close message'),
      // Default ARIA values if not set by template
      // Template should set these based on message type
      defaults: {
        live: 'polite',
        role: 'status',
      },
      // Map message types to appropriate ARIA live values
      liveByType: {
        error: 'assertive',
        warning: 'assertive',
        status: 'polite',
        info: 'polite',
      },
    },
  };

  /**
   * WeakMap to track initialized messages for cleanup.
   *
   * @type {WeakMap}
   */
  const initializedMessages = new WeakMap();

  /**
   * Creates a close button element with proper accessibility attributes.
   *
   * @param {string} messageId - Unique identifier for the message.
   * @return {HTMLElement} The close button wrapper element.
   */
  const createCloseButton = (messageId) => {
    try {
      // Create wrapper
      const closeBtnWrapper = document.createElement('div');
      closeBtnWrapper.classList.add(CONFIG.selectors.buttonWrapper);

      // Create button
      const closeBtn = document.createElement('button');
      closeBtn.setAttribute('type', 'button');
      closeBtn.classList.add(CONFIG.selectors.closeButton);
      closeBtn.setAttribute('aria-label', CONFIG.aria.label);
      closeBtn.setAttribute('aria-controls', messageId);

      // No icon markup: the close glyph is the Google Material `close.svg`
      // file, drawn by css/components/messages.css on `.messages__close`
      // (mask-image on ::before, painted with currentColor).

      // Add visually hidden text for screen readers.
      const closeBtnText = document.createElement('span');
      closeBtnText.classList.add(CONFIG.selectors.visuallyHidden);
      closeBtnText.textContent = CONFIG.aria.label;
      closeBtn.appendChild(closeBtnText);

      closeBtnWrapper.appendChild(closeBtn);

      return closeBtnWrapper;
    } catch (error) {
      /* eslint-disable no-console */
      if (window.console && console.error) {
        console.error('APEX Theme: Failed to create close button', error);
      }
      /* eslint-enable no-console */
      return null;
    }
  };

  /**
   * Cleans up event listeners and references for a message.
   *
   * @param {HTMLElement} message - The message element to clean up.
   */
  const cleanupMessage = (message) => {
    const data = initializedMessages.get(message);
    if (data && data.closeHandler) {
      const closeBtn = message.querySelector(
        `.${CONFIG.selectors.closeButton}`,
      );
      if (closeBtn) {
        closeBtn.removeEventListener('click', data.closeHandler);
      }
    }
    initializedMessages.delete(message);
  };

  /**
   * Handles the close button click event with animation and cleanup.
   *
   * @param {HTMLElement} message - The message element to close.
   * @param {MouseEvent} event - The click event.
   */
  const handleCloseClick = (message, event) => {
    try {
      event.preventDefault();
      event.stopPropagation();

      // Add hidden class for CSS animation
      message.classList.add(CONFIG.selectors.hiddenClass);

      // Announce through core's live region (`#drupal-live-announce`,
      // core/misc/announce.js:36-43,105), not a second one: core debounces
      // and merges announcements, which a private region cannot join.
      //
      // Priority is narrowed because `Drupal.announce()` understands only
      // 'polite' and 'assertive' (core/misc/announce.js:63) and this runs
      // against markup it did not render.
      const priority =
        message.getAttribute('aria-live') === 'assertive'
          ? 'assertive'
          : 'polite';
      Drupal.announce(Drupal.t('Message closed'), priority);

      // Remove from DOM after animation completes
      setTimeout(() => {
        if (message.parentNode) {
          // Clean up event listeners
          cleanupMessage(message);

          // Trigger custom event for other scripts
          const removeEvent = new CustomEvent('apex:messageRemoved', {
            detail: { message },
            bubbles: true,
          });
          document.dispatchEvent(removeEvent);

          // Remove from DOM
          message.parentNode.removeChild(message);
        }
      }, CONFIG.animation.removeDelay);
    } catch (error) {
      /* eslint-disable no-console */
      if (window.console && console.error) {
        console.error('APEX Theme: Error closing message', error);
      }
      /* eslint-enable no-console */
    }
  };

  /**
   * Determines the message type from CSS classes.
   *
   * @param {HTMLElement} message - The message element.
   * @return {string} The message type (error, warning, status, info, or default).
   */
  const getMessageType = (message) => {
    if (!message || !message.classList) {
      return 'status'; // Default fallback
    }

    // `find` returns the first match, so the more severe type wins.
    const messageTypes = ['error', 'warning', 'status', 'info'];
    const matched = messageTypes.find((type) =>
      message.classList.contains(`messages--${type}`),
    );

    return matched || 'status'; // Default fallback
  };

  /**
   * Adds a close button to the message with proper error handling.
   *
   * @param {HTMLElement} message - The message element.
   */
  const closeMessage = (message) => {
    try {
      // Validate message element
      if (!message || !(message instanceof HTMLElement)) {
        throw new Error('Invalid message element');
      }

      // Check if already initialized
      if (initializedMessages.has(message)) {
        return;
      }

      // Find or create message container
      let messageContainer = message.querySelector(CONFIG.selectors.container);

      // If no container found, use the message itself
      if (!messageContainer) {
        messageContainer = message;
      }

      // Generate unique ID if not present
      if (!message.id) {
        message.id = `apex-message-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
      }

      // Set ARIA attributes for accessibility
      // Respect existing attributes from template, only set if missing
      if (!message.hasAttribute('role')) {
        // Try to determine message type from CSS classes
        const messageType = getMessageType(message);
        const role =
          messageType === 'error' || messageType === 'warning'
            ? 'alert'
            : 'status';
        message.setAttribute('role', role);
      }

      if (!message.hasAttribute('aria-live')) {
        // Try to determine message type from CSS classes
        const messageType = getMessageType(message);
        const ariaLive =
          CONFIG.aria.liveByType[messageType] || CONFIG.aria.defaults.live;
        message.setAttribute('aria-live', ariaLive);
      }

      // Set aria-atomic if not present (ensures complete message is announced)
      if (!message.hasAttribute('aria-atomic')) {
        message.setAttribute('aria-atomic', 'true');
      }

      // Create and add close button
      const closeBtnWrapper = createCloseButton(message.id);
      if (!closeBtnWrapper) {
        throw new Error('Failed to create close button');
      }

      messageContainer.appendChild(closeBtnWrapper);

      // Get the button element for event handling
      const closeBtn = closeBtnWrapper.querySelector(
        `.${CONFIG.selectors.closeButton}`,
      );
      if (!closeBtn) {
        throw new Error('Close button not found after creation');
      }

      // Create bound event handler for cleanup
      const boundHandleClose = handleCloseClick.bind(null, message);
      closeBtn.addEventListener('click', boundHandleClose);

      // Store reference for cleanup
      initializedMessages.set(message, {
        closeHandler: boundHandleClose,
        closeButton: closeBtn,
      });

      // Trigger custom event
      const initEvent = new CustomEvent('apex:messageInitialized', {
        detail: { message },
        bubbles: true,
      });
      message.dispatchEvent(initEvent);
    } catch (error) {
      /* eslint-disable no-console */
      if (window.console && console.error) {
        console.error(
          'APEX Theme: Failed to initialize message close button',
          error,
        );
      }
      /* eslint-enable no-console */
    }
  };

  /**
   * Drupal behavior for APEX Theme messages.
   *
   * @type {Drupal~behavior}
   *
   * @prop {Drupal~behaviorAttach} attach
   *   Attaches close button functionality to messages.
   * @prop {Drupal~behaviorDetach} detach
   *   Removes close button functionality and cleans up event listeners.
   */
  Drupal.behaviors.apexMessages = {
    attach(context, settings) {
      // Use once() to ensure single initialization per element
      const messages = once('apex-messages', CONFIG.selectors.message, context);

      // Process each message
      messages.forEach(function closeEachMessage(message) {
        closeMessage(message);
      });

      // Move focus to an error, once per page. A failed server-side
      // validation reloads the page and leaves focus on <body>, so keyboard
      // users would have to Tab back to the failed field. Only errors move
      // focus; a status message must not. `tabindex="-1"` makes the region
      // focusable without adding it to the tab order.
      once('apex-message-focus', 'body', context).forEach(
        function focusFirstError() {
          const firstError = document.querySelector(
            '[data-drupal-messages] .messages--error, .messages--error',
          );

          if (!firstError) {
            return;
          }

          // Only when a form actually failed: an error message can also be a
          // PHP notice on a page nothing was submitted on. A failed validation
          // always marks its fields, so an invalid control is the signal.
          const invalid = document.querySelector(
            '[aria-invalid="true"], .form-item--error, .error[data-drupal-selector]',
          );

          if (!invalid) {
            return;
          }

          if (!firstError.hasAttribute('tabindex')) {
            firstError.setAttribute('tabindex', '-1');
          }

          firstError.focus({ preventScroll: false });
        },
      );

      // Log initialization in development mode
      if (settings.apex_theme && settings.apex_theme.debug) {
        /* eslint-disable no-console */
        if (messages.length > 0 && window.console && console.log) {
          console.log(`APEX Theme: Initialized ${messages.length} message(s)`);
        }
        /* eslint-enable no-console */
      }
    },

    detach(context, settings, trigger) {
      if (trigger === 'unload') {
        // Same id and selector as attach so behavior can re-run on Ajax re-attach.
        once.remove('apex-messages', CONFIG.selectors.message, context);
      }
      // Clean up listeners when context is detached (e.g. Ajax replace)
      if (trigger !== 'unload') {
        // Find all messages in the context being detached
        const messages = context.querySelectorAll
          ? context.querySelectorAll(CONFIG.selectors.message)
          : [];

        // Clean up each message
        messages.forEach(function cleanupEachMessage(message) {
          if (initializedMessages.has(message)) {
            cleanupMessage(message);

            // Remove the close button wrapper
            const closeBtnWrapper = message.querySelector(
              `.${CONFIG.selectors.buttonWrapper}`,
            );
            if (closeBtnWrapper && closeBtnWrapper.parentNode) {
              closeBtnWrapper.parentNode.removeChild(closeBtnWrapper);
            }

            // Remove the once() marker
            if (message.dataset.onceApexMessages) {
              delete message.dataset.onceApexMessages;
            }
          }
        });

        // Log cleanup in development mode
        if (
          settings.apex_theme &&
          settings.apex_theme.debug &&
          messages.length > 0
        ) {
          /* eslint-disable no-console */
          if (window.console && console.log) {
            console.log(`APEX Theme: Cleaned up ${messages.length} message(s)`);
          }
          /* eslint-enable no-console */
        }
      }
    },
  };

  /**
   * Public API for programmatic message closing.
   *
   * @namespace
   */
  Drupal.apex.messages = {
    /**
     * Programmatically close a message.
     *
     * @param {HTMLElement|string} messageOrId - Message element or ID.
     * @return {boolean} True if message was closed, false otherwise.
     */
    close(messageOrId) {
      try {
        const message =
          typeof messageOrId === 'string'
            ? document.getElementById(messageOrId)
            : messageOrId;

        if (message && message.classList) {
          const closeBtn = message.querySelector(
            `.${CONFIG.selectors.closeButton}`,
          );
          if (closeBtn) {
            closeBtn.click();
            return true;
          }
        }
        return false;
      } catch (error) {
        /* eslint-disable no-console */
        if (window.console && console.error) {
          console.error('APEX Theme: Failed to close message', error);
        }
        /* eslint-enable no-console */
        return false;
      }
    },

    /**
     * Close all messages.
     *
     * @return {number} Number of messages closed.
     */
    closeAll() {
      let count = 0;
      try {
        const messages = document.querySelectorAll(CONFIG.selectors.message);
        messages.forEach(function closeAndCountMessage(message) {
          if (Drupal.apex.messages.close(message)) {
            count += 1;
          }
        });
      } catch (error) {
        /* eslint-disable no-console */
        if (window.console && console.error) {
          console.error('APEX Theme: Failed to close all messages', error);
        }
        /* eslint-enable no-console */
      }
      return count;
    },

    /**
     * Get configuration (read-only).
     *
     * @return {Object} Configuration object.
     */
    getConfig() {
      // Return a frozen copy to prevent modifications
      return Object.freeze({ ...CONFIG });
    },
  };

  // Legacy API support for backward compatibility
  Drupal.apex.closeMessage = closeMessage;
})(Drupal, drupalSettings, once);
