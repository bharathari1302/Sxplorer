#!/usr/bin/env python3
import sys
import os

# --- FIX: Make the script location-aware ---
# This is the crucial fix. It finds the script's own directory
# and adds it to the list of places Python looks for modules.
# This ensures it can always find 'config.py'.
script_dir = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, script_dir)
# --- End of Fix ---

try:
    from twilio.rest import Client
    from twilio.base.exceptions import TwilioRestException
    # Now this import will work correctly, regardless of the working directory
    from config import TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN, TWILIO_PHONE_NUMBER
except ImportError as e:
    # This will catch the error if config.py is missing or has a syntax error
    sys.stderr.write(f"Fatal Error: Could not import necessary modules. Check config.py and Twilio installation. Details: {e}\n")
    sys.exit(1)


def send_message(recipient, body):
    """Initializes Twilio client and sends a message."""
    try:
        client = Client(TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN)
        
        message = client.messages.create(
            to=recipient,
            from_=TWILIO_PHONE_NUMBER,
            body=body
        )
        # On success, print the SID so PHP can log it if needed.
        print(f"Message sent successfully. SID: {message.sid}")

    except TwilioRestException as e:
        # If Twilio gives an error, write it to stderr so PHP can log it.
        sys.stderr.write(f"Twilio API Error: {e}\n")
    except Exception as e:
        # Catch any other unexpected error.
        sys.stderr.write(f"An unexpected error occurred during message sending: {e}\n")


# This part of the code remains the same.
if __name__ == "__main__":
    if len(sys.argv) != 3:
        sys.stderr.write(f"Error: Incorrect number of arguments. Expected 3, got {len(sys.argv)}.\n")
        sys.exit(1)

    recipient_number = sys.argv[1]
    message_text = sys.argv[2]
    
    send_message(recipient_number, message_text)